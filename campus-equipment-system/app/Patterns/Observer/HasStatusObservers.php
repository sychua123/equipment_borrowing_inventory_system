<?php

namespace App\Patterns\Observer;

use Illuminate\Support\Facades\DB;

/**
 * Subject role of the Observer pattern: keeps the observer list
 * and notifies every observer when the status changes.
 */
trait HasStatusObservers
{
    /** @var StatusObserver[] */
    protected static array $statusObservers = [];

    public static function attachStatusObserver(StatusObserver $observer): void
    {
        static::$statusObservers[] = $observer;
    }

    public static function detachStatusObserver(StatusObserver $observer): void
    {
        static::$statusObservers = array_values(array_filter(
            static::$statusObservers,
            fn (StatusObserver $o) => $o !== $observer
        ));
    }

    /**
     * The ONLY place that should change an equipment status.
     */
    public function changeStatus(string $newStatus, ?int $changedBy = null, ?string $remarks = null): void
    {
        $oldStatus = (string) $this->status;

        if ($oldStatus === $newStatus) {
            return;
        }

        DB::transaction(function () use ($oldStatus, $newStatus, $changedBy, $remarks) {
            $this->forceFill(['status' => $newStatus])->save();
            $this->notifyStatusObservers($oldStatus, $newStatus, $changedBy, $remarks);
        });
    }

    protected function notifyStatusObservers(string $oldStatus, string $newStatus, ?int $changedBy, ?string $remarks): void
    {
        foreach (static::$statusObservers as $observer) {
            $observer->update($this, $oldStatus, $newStatus, $changedBy, $remarks);
        }
    }
}