<?php

namespace App\Support;

use App\Models\Khedmot;

class FundCollectionSmsMessage
{
    public static function isEligible(Khedmot $khedmot): bool
    {
        return (float) $khedmot->khedmot_amount > 0;
    }

    public static function build(Khedmot $khedmot): ?string
    {
        if (! self::isEligible($khedmot) || ! $khedmot->member) {
            return null;
        }

        $member = $khedmot->member;
        $khedmotAmount = 'খেদমতঃ '.$khedmot->khedmot_amount;
        $manotAmount = (float) $khedmot->manat_amount > 0
            ? 'মানতঃ '.$khedmot->manat_amount
            : '';
        $programName = $khedmot->program ? $khedmot->program->name : ' অন্যান্য';

        return "শুকরিয়া $programName, \n$member->name, ID: $member->kollan_id, $khedmotAmount,$manotAmount টাকা হাদিয়া আপনার প্রোফাইলে জমা হয়েছে ।\n\n-বঃ স্থাঃ দক্ষিণ কুতুবখালী।";
    }
}
