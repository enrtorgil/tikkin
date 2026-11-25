<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Los tipos «baja» e «injustificada» pasan a ser subtipos del tipo «ausencia»
     * (leave). Además se rellenan los subtipos que falten en datos antiguos para
     * que todas las ausencias tengan tipo + subtipo coherentes.
     */
    public function up(): void
    {
        DB::table('absences')->where('type', 'sick')->update(['type' => 'leave', 'subtype' => 'sick']);
        DB::table('absences')->where('type', 'unjustified')->update(['type' => 'leave', 'subtype' => 'unjustified']);

        DB::table('absences')->where('type', 'leave')->whereNull('subtype')->update(['subtype' => 'permit']);
        DB::table('absences')->where('type', 'vacation')->whereNull('subtype')->update(['subtype' => 'personal']);
        DB::table('absences')->where('type', 'holiday')->whereNull('subtype')->update(['subtype' => 'national']);
    }

    public function down(): void
    {
        DB::table('absences')->where('type', 'leave')->where('subtype', 'sick')->update(['type' => 'sick', 'subtype' => null]);
        DB::table('absences')->where('type', 'leave')->where('subtype', 'unjustified')->update(['type' => 'unjustified', 'subtype' => null]);
    }
};
