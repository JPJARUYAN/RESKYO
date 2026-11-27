<?php

namespace Tests\Unit;

use App\Models\Dispatch;
use PHPUnit\Framework\TestCase;

/**
 * Pure model-level tests for the dispatch status machine. No database needed:
 * Dispatch instances are plain Eloquent shells carrying only the status.
 */
class DispatchTransitionTest extends TestCase
{
    private function dispatch(string $status): Dispatch
    {
        return new Dispatch(['status' => $status]);
    }

    public function test_forward_progression_follows_the_lifecycle(): void
    {
        $this->assertTrue($this->dispatch(Dispatch::STATUS_ASSIGNED)->canTransitionTo(Dispatch::STATUS_ACCEPTED));
        $this->assertTrue($this->dispatch(Dispatch::STATUS_ACCEPTED)->canTransitionTo(Dispatch::STATUS_EN_ROUTE));
        $this->assertTrue($this->dispatch(Dispatch::STATUS_EN_ROUTE)->canTransitionTo(Dispatch::STATUS_ARRIVED_ON_SCENE));
        $this->assertTrue($this->dispatch(Dispatch::STATUS_ARRIVED_ON_SCENE)->canTransitionTo(Dispatch::STATUS_OPERATION_ONGOING));
        $this->assertTrue($this->dispatch(Dispatch::STATUS_ARRIVED_ON_SCENE)->canTransitionTo(Dispatch::STATUS_INCIDENT_COMPLETED));
        $this->assertTrue($this->dispatch(Dispatch::STATUS_OPERATION_ONGOING)->canTransitionTo(Dispatch::STATUS_INCIDENT_COMPLETED));
    }

    public function test_decline_is_allowed_from_assigned_and_accepted(): void
    {
        $this->assertTrue($this->dispatch(Dispatch::STATUS_ASSIGNED)->canTransitionTo(Dispatch::STATUS_DECLINED));
        $this->assertTrue($this->dispatch(Dispatch::STATUS_ACCEPTED)->canTransitionTo(Dispatch::STATUS_DECLINED));
    }

    public function test_skipping_steps_is_forbidden(): void
    {
        $this->assertFalse($this->dispatch(Dispatch::STATUS_ASSIGNED)->canTransitionTo(Dispatch::STATUS_EN_ROUTE));
        $this->assertFalse($this->dispatch(Dispatch::STATUS_ASSIGNED)->canTransitionTo(Dispatch::STATUS_INCIDENT_COMPLETED));
        $this->assertFalse($this->dispatch(Dispatch::STATUS_ACCEPTED)->canTransitionTo(Dispatch::STATUS_ARRIVED_ON_SCENE));
        $this->assertFalse($this->dispatch(Dispatch::STATUS_EN_ROUTE)->canTransitionTo(Dispatch::STATUS_INCIDENT_COMPLETED));
        $this->assertFalse($this->dispatch(Dispatch::STATUS_ACCEPTED)->canTransitionTo(Dispatch::STATUS_INCIDENT_COMPLETED));
    }

    public function test_terminal_statuses_have_no_outgoing_transitions(): void
    {
        foreach ([Dispatch::STATUS_DECLINED, Dispatch::STATUS_INCIDENT_COMPLETED] as $terminal) {
            foreach (Dispatch::statuses() as $target) {
                if ($target === $terminal) {
                    continue;
                }
                $this->assertFalse(
                    $this->dispatch($terminal)->canTransitionTo($target),
                    "{$terminal} must not transition to {$target}"
                );
            }
        }
    }

    public function test_reapplying_the_same_status_is_allowed(): void
    {
        foreach (Dispatch::statuses() as $status) {
            $this->assertTrue($this->dispatch($status)->canTransitionTo($status));
        }
    }

    public function test_static_matrix_covers_every_declared_status(): void
    {
        $fromStatuses = array_keys(Dispatch::TRANSITIONS);

        $this->assertEqualsCanonicalizing(
            [Dispatch::STATUS_ASSIGNED, Dispatch::STATUS_ACCEPTED, Dispatch::STATUS_EN_ROUTE, Dispatch::STATUS_ARRIVED_ON_SCENE, Dispatch::STATUS_OPERATION_ONGOING],
            $fromStatuses
        );
    }
}
