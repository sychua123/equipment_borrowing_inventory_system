<?php

namespace App\Patterns\Observer;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Subject role of the Observer pattern for User management.
 */
trait HasUserObservers
{
    /** @var UserObserver[] */
    protected static array $userObservers = [];

    public static function attachUserObserver(UserObserver $observer): void
    {
        static::$userObservers[] = $observer;
    }

    public static function detachUserObserver(UserObserver $observer): void
    {
        static::$userObservers = array_values(array_filter(
            static::$userObservers,
            fn(UserObserver $o) => $o !== $observer
        ));
    }

    public function changeActiveStatus(bool $activate, ?User $performedBy = null): void
{
    $newStatus = $activate ? 'active' : 'inactive';

    if ($this->account_status === $newStatus) {
        return;
    }

    DB::transaction(function () use ($newStatus, $performedBy) {
        $this->forceFill(['account_status' => $newStatus])->save();
        $this->notifyUserObservers($newStatus, $performedBy, ['account_status' => $newStatus]);
    });
}

    public function notifyUserObservers(string $event, ?User $performedBy = null, array $changes = []): void
    {
        foreach (static::$userObservers as $observer) {
            $observer->update($this, $event, $performedBy, $changes);
        }
    }
}