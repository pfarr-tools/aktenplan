<?php

/*
 * Aktenplansuche
 *
 * @package aktenplan
 * @author Christoph Fischer <chris@toph.de>
 * @copyright (c) Christoph Fischer, https://christoph-fischer.de
 * @license https://www.gnu.org/licenses/gpl-3.0.txt GPL 3.0 or later
 * @link https://codeberg.org/pfarr.tools/aktenplan/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Official fachliche Angaben from aktenplan.xlsm that were previously only
 * available in the workbook (issue #2 / #1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('signatures', function (Blueprint $table) {
            $table->text('prescribed_records')->nullable()->after('folder_path');
            $table->text('formation_keywords')->nullable()->after('prescribed_records');
            $table->text('structure_proposal')->nullable()->after('formation_keywords');
            $table->text('filing_help')->nullable()->after('structure_proposal');
            $table->text('cross_references')->nullable()->after('filing_help');
        });
    }

    public function down(): void
    {
        Schema::table('signatures', function (Blueprint $table) {
            $table->dropColumn([
                'prescribed_records',
                'formation_keywords',
                'structure_proposal',
                'filing_help',
                'cross_references',
            ]);
        });
    }
};
