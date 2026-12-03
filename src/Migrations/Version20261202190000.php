<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create api_keys table';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('api_keys');
        $table->addColumn('id', 'guid');
        $table->addColumn('key_hash', 'string', ['length' => 64]);
        $table->addColumn('key_prefix', 'string', ['length' => 16]);
        $table->addColumn('name', 'string', ['length' => 120]);
        $table->addColumn('created_at', 'datetime_immutable');
        $table->addColumn('expires_at', 'datetime_immutable', ['notnull' => false]);
        $table->addColumn('revoked_at', 'datetime_immutable', ['notnull' => false]);
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['key_hash'], 'api_keys_hash_unique');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('api_keys');
    }
}
