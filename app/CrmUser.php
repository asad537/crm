<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;

class CrmUser extends Authenticatable
{
    use Notifiable;

    protected $table = 'crm_users';

    /** Per-object cache for roleForWorkspace(); not a database column. */
    protected $workspaceRoleMemo = [];

    protected $fillable = [
        'name', 'email', 'password', 'role', 'team_lead_id', 'production_facility_id', 'allowed_ip',
        'imap_host', 'imap_port', 'imap_encryption',
        'smtp_host', 'smtp_port', 'smtp_encryption',
        'email_user', 'email_pass', 'signature',
    ];

    protected $hidden = [
        'password', 'remember_token',
        'email_pass', // legacy plaintext mailbox password — never serialize
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
        'imap_login_fallback_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    /** Use the CRM reset route (not the default web one). */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\CrmResetPassword($token));
    }

    public function isAdmin()
    {
        return in_array($this->activeWorkspaceRole(), ['admin', 'super_admin'], true);
    }

    public function isSuperAdmin()
    {
        return $this->activeWorkspaceRole() === 'super_admin';
    }

    /**
     * Mail client: only the people listed in config('crm.mail.overseers') see every shared mailbox
     * (read-only). Everyone else, other owners / admins / sales managers included, sees only their own.
     */
    public function canSeeAllMailboxes()
    {
        return in_array(strtolower(trim((string) $this->email)), (array) config('crm.mail.overseers', []), true);
    }

    public function isSalesManager()
    {
        return $this->activeWorkspaceRole() === 'sales_manager';
    }

    public function isSales()
    {
        return $this->activeWorkspaceRole() === 'sales';
    }

    public function isDesigner()
    {
        return $this->activeWorkspaceRole() === 'designer';
    }

    /** Admins always have Proposal access; designers only if an admin granted it. */
    public function canAccessProposals()
    {
        if ($this->isAdmin()) return true;
        return $this->isDesigner() && (bool) ($this->proposal_access ?? false);
    }

    /** Admin (incl. owner) and designers explicitly granted Print Ready access. */
    public function canAccessPrintReady()
    {
        if ($this->isAdmin()) return true;
        return $this->isDesigner() && (bool) ($this->print_ready_access ?? false);
    }

    public function isPrepress()
    {
        return $this->activeWorkspaceRole() === 'prepress';
    }

    public function isRetention()
    {
        return $this->activeWorkspaceRole() === 'retention';
    }

    public function isQC()
    {
        return $this->activeWorkspaceRole() === 'qc';
    }

    public function isShipping()
    {
        return $this->activeWorkspaceRole() === 'shipping';
    }

    public function isEstimator()
    {
        return $this->activeWorkspaceRole() === 'estimator';
    }

    public function isTeamLead()
    {
        return $this->activeWorkspaceRole() === 'team_lead';
    }

    /** Supervisor Lead: reviews estimate tickets (the role that used to be called team_lead). */
    public function isSupervisorLead()
    {
        return $this->activeWorkspaceRole() === 'supervisor_lead';
    }

    /** Sales hierarchy: the team lead this (sales) user reports to. */
    public function salesTeamLead()
    {
        return $this->belongsTo(CrmUser::class, 'team_lead_id');
    }

    /** Sales hierarchy: sales agents who report to this team lead. */
    public function salesTeamMembers()
    {
        return $this->hasMany(CrmUser::class, 'team_lead_id');
    }

    /**
     * Which sales agents' data this user may see.
     *  - null            => no restriction (managers / admins see everyone)
     *  - [id, id, ...]   => only these crm_user ids (a team lead sees their team + self;
     *                       a sales agent sees only themselves)
     * The estimate-review Supervisor Lead is scoped by the review pool elsewhere, so here
     * they (and any other role) default to their own id, never to everyone.
     */
    public function visibleSalesAgentIds()
    {
        if ($this->isAdmin() || $this->isSalesManager()) {
            return null;
        }
        if ($this->isTeamLead()) {
            return self::where('team_lead_id', $this->id)->pluck('id')
                ->push($this->id)->unique()->values()->all();
        }
        return [$this->id];
    }

    public function isProductionManager()
    {
        return $this->activeWorkspaceRole() === 'production_manager';
    }

    public function isPressOperator()
    {
        return $this->activeWorkspaceRole() === 'press_operator';
    }

    public function isFinishingOperator()
    {
        return $this->activeWorkspaceRole() === 'finishing_operator';
    }

    public function isWarehouse()
    {
        return $this->activeWorkspaceRole() === 'warehouse';
    }

    public function isAccounts()
    {
        return $this->activeWorkspaceRole() === 'accounts';
    }

    /** Full control of the Jobs module (any job: create, job card, stage, status, dummy, challan, delete). */
    public function canManageDesignJobs()
    {
        return $this->isAdmin() || $this->isAccounts();
    }

    public function productionFacility()
    {
        return $this->belongsTo(ProductionFacility::class, 'production_facility_id');
    }

    /** Mailboxes connected by this user (Outlook-style mail client). */
    public function mailAccounts()
    {
        return $this->hasMany(CrmMailAccount::class, 'crm_user_id');
    }

    public function canAssign()
    {
        return in_array($this->activeWorkspaceRole(), ['super_admin', 'admin', 'sales_manager'], true);
    }

    public function workspaces()
    {
        return $this->belongsToMany(CrmWorkspace::class, 'crm_user_workspace', 'crm_user_id', 'workspace_id')
            ->withPivot('role')->withTimestamps();
    }

    public function activeWorkspaceRole()
    {
        $workspaceId = \App\Support\CrmWorkspaceContext::id();
        if (!$workspaceId && function_exists('session')) {
            $workspaceId = session('crm_workspace_id');
        }
        if (!$workspaceId) return $this->role;

        return $this->roleForWorkspace($workspaceId) ?: $this->role;
    }

    /**
     * Return the role assigned on the workspace pivot. The legacy role column is
     * not authoritative for users who belong to more than one CRM workspace.
     */
    public function roleForWorkspace($workspaceId)
    {
        $workspaceId = (int) $workspaceId;
        if (!$workspaceId) return null;

        // Remembered on this user object, i.e. for the rest of the request: layouts call isAdmin()/isSales()
        // dozens of times per page and each call used to run this query again.
        if (array_key_exists($workspaceId, $this->workspaceRoleMemo)) {
            return $this->workspaceRoleMemo[$workspaceId];
        }

        if ($this->relationLoaded('workspaces')) {
            $workspace = $this->workspaces->firstWhere('id', $workspaceId);
            if ($workspace) return $this->workspaceRoleMemo[$workspaceId] = $workspace->pivot->role;
        }

        $workspace = $this->workspaces()->where('crm_workspaces.id', $workspaceId)->first();
        return $this->workspaceRoleMemo[$workspaceId] = ($workspace ? $workspace->pivot->role : null);
    }

    /** Drop the remembered workspace roles (call after changing this same user object's workspace roles). */
    public function forgetWorkspaceRoles()
    {
        $this->workspaceRoleMemo = [];
        return $this;
    }

    public function scopeInWorkspace($query, $workspaceId = null, array $roles = null)
    {
        $workspaceId = $workspaceId ?: \App\Support\CrmWorkspaceContext::id();
        return $query->whereHas('workspaces', function ($q) use ($workspaceId, $roles) {
            $q->where('crm_workspaces.id', $workspaceId);
            if ($roles) $q->whereIn('crm_user_workspace.role', $roles);
        });
    }

    public function getRoleLabel()
    {
        switch ($this->activeWorkspaceRole()) {
            case 'super_admin':   return 'Owner';
            case 'admin':         return 'Administrator';
            case 'sales_manager': return 'Sales Manager';
            case 'sales':         return 'Sales Agent';
            case 'designer':      return 'Designer';
            case 'prepress':      return 'Prepress';
            case 'retention':     return 'Customer Retention Team';
            case 'qc':            return 'QC Inspector';
            case 'shipping':      return 'Shipping Agent';
            case 'estimator':     return 'Estimator';
            case 'team_lead':     return 'Team Lead';
            case 'supervisor_lead': return 'Supervisor Lead';
            case 'production_manager': return 'Production Manager';
            case 'press_operator': return 'Press Operator';
            case 'finishing_operator': return 'Finishing Operator';
            case 'warehouse': return 'Warehouse Officer';
            case 'accounts': return 'Accounts Officer';
            default:              return ucfirst($this->activeWorkspaceRole());
        }
    }
}
