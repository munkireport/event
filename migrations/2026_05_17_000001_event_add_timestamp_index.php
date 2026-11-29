<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class EventAddTimestampIndex extends Migration
{
    private $tableName = 'event';
    private $indexName = 'event_timestamp';

    public function up()
    {
        $capsule = new Capsule();

        if (! $capsule::schema()->hasTable($this->tableName)) {
            return;
        }

        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->index('timestamp', $this->indexName);
        });
    }

    public function down()
    {
        $capsule = new Capsule();

        if (! $capsule::schema()->hasTable($this->tableName)) {
            return;
        }

        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropIndex($this->indexName);
        });
    }
}
