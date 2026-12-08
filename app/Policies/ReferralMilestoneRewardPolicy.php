<?php

namespace App\Policies;

use App\Models\ReferralMilestoneReward;
use App\Models\User;

class ReferralMilestoneRewardPolicy
{
    /**
     * Determine whether the user can view milestone rewards.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('referral_milestones.view');
    }

    public function view(User $user, ReferralMilestoneReward $reward): bool
    {
        return $user->hasPermission('referral_milestones.view');
    }

    public function update(User $user, ReferralMilestoneReward $reward): bool
    {
        return $user->hasPermission('referral_milestones.manage');
    }
}
