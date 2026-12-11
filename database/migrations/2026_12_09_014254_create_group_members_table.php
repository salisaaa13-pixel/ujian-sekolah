<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_members', function (Blueprint $table) {
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('group_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('student_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->dateTime('created_at', 6);

            $table->primary(['tenant_id', 'group_id', 'student_id']);

            $table->foreign(['tenant_id', 'group_id'])
                ->references(['tenant_id', 'id'])
                ->on('groups')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign(['tenant_id', 'student_id'])
                ->references(['tenant_id', 'id'])
                ->on('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->index(['tenant_id', 'student_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_members');
    }
};
