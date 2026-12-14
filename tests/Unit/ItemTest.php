<?php

namespace Tests\Unit;

use App\Models\Item;
use Tests\TestCase;

class ItemTest extends TestCase
{
    public function test_item_labels_are_in_indonesian(): void
    {
        $item = new Item([
            'type' => 'lost',
            'status' => 'in_verification',
        ]);

        $this->assertSame('Hilang', $item->typeLabel());
        $this->assertSame('Verifikasi', $item->statusLabel());
    }

    public function test_ticket_code_is_displayed_with_a_hash_prefix(): void
    {
        $item = new Item;
        $item->setRawAttributes([
            'id' => 42,
            'ticket_code' => 'TMN-042',
        ]);

        $this->assertSame('#TMN-042', $item->ticketCode());
    }

    public function test_open_reports_of_both_types_can_receive_claims_until_approval(): void
    {
        $item = new Item([
            'type' => 'found',
            'status' => 'open',
            'is_taken_down' => false,
        ]);

        $this->assertTrue($item->canReceiveClaims());

        $item->type = 'lost';
        $this->assertTrue($item->canReceiveClaims());
        $item->status = 'awaiting_handover';
        $this->assertFalse($item->canReceiveClaims());

        $item->status = 'resolved';

        $this->assertFalse($item->canReceiveClaims());
    }
}
