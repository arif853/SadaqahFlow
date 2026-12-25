<?php

namespace Tests\Unit;

use App\Models\Khedmot;
use App\Models\Member;
use App\Models\ProgramType;
use App\Support\FundCollectionSmsMessage;
use PHPUnit\Framework\TestCase;

class FundCollectionSmsMessageTest extends TestCase
{
    public function test_it_builds_the_existing_collection_message(): void
    {
        $khedmot = $this->makeKhedmot(250, 10);
        $member = new Member;
        $member->name = 'Test Member';
        $member->kollan_id = 'K-001';
        $program = new ProgramType;
        $program->name = 'Test Program';
        $khedmot->setRelation('member', $member);
        $khedmot->setRelation('program', $program);

        $this->assertSame(
            "শুকরিয়া Test Program, \nTest Member, ID:K-001, খেদমতঃ250,মানতঃ10 খেদমত জমা সফল হয়েছে ।\n\n-বঃ স্থাঃ দক্ষিণ কুতুবখালী।",
            FundCollectionSmsMessage::build($khedmot)
        );
    }

    public function test_it_only_builds_a_message_when_khedmot_amount_is_positive(): void
    {
        $khedmot = $this->makeKhedmot(0, 10);

        $this->assertFalse(FundCollectionSmsMessage::isEligible($khedmot));
        $this->assertNull(FundCollectionSmsMessage::build($khedmot));
    }

    private function makeKhedmot(int $khedmotAmount, int $manatAmount): Khedmot
    {
        $khedmot = new Khedmot;
        $khedmot->khedmot_amount = $khedmotAmount;
        $khedmot->manat_amount = $manatAmount;

        return $khedmot;
    }
}
