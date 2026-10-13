<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261013151823 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the portfolio editorial model in a dedicated database (MySQL or SQLite).';
    }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\AbstractMySQLPlatform) {
            $this->addSql('CREATE TABLE technology (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, slug VARCHAR(180) NOT NULL, category VARCHAR(180) NOT NULL, icon VARCHAR(30) NOT NULL, UNIQUE INDEX UNIQ_F463524D989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8');
            $this->addSql('CREATE TABLE project_image (id INT AUTO_INCREMENT NOT NULL, image_path VARCHAR(255) NOT NULL, alt_text VARCHAR(255) NOT NULL, display_order INT NOT NULL, project_id INT NOT NULL, INDEX IDX_D6680DC1166D1F9C (project_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8');
            $this->addSql('CREATE TABLE project (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(180) NOT NULL, slug VARCHAR(180) NOT NULL, summary VARCHAR(500) NOT NULL, description LONGTEXT NOT NULL, context LONGTEXT NOT NULL, objectives LONGTEXT NOT NULL, features LONGTEXT NOT NULL, architecture LONGTEXT NOT NULL, challenges LONGTEXT NOT NULL, solutions LONGTEXT NOT NULL, skills LONGTEXT NOT NULL, featured_image VARCHAR(255) DEFAULT NULL, github_url VARCHAR(500) DEFAULT NULL, demo_url VARCHAR(500) DEFAULT NULL, is_published TINYINT NOT NULL, is_featured TINYINT NOT NULL, display_order INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, category_id INT NOT NULL, UNIQUE INDEX UNIQ_2FB3D0EE989D9B62 (slug), INDEX IDX_2FB3D0EE12469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8');
            $this->addSql('CREATE TABLE project_technology (project_id INT NOT NULL, technology_id INT NOT NULL, INDEX IDX_ECC5297F166D1F9C (project_id), INDEX IDX_ECC5297F4235D463 (technology_id), PRIMARY KEY (project_id, technology_id)) DEFAULT CHARACTER SET utf8');
            $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, slug VARCHAR(180) NOT NULL, UNIQUE INDEX UNIQ_64C19C1989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8');
            $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8');
            $this->addSql('ALTER TABLE project_image ADD CONSTRAINT FK_D6680DC1166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE12469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
            $this->addSql('ALTER TABLE project_technology ADD CONSTRAINT FK_ECC5297F166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE project_technology ADD CONSTRAINT FK_ECC5297F4235D463 FOREIGN KEY (technology_id) REFERENCES technology (id) ON DELETE CASCADE');
            return;
        }
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\SQLitePlatform, 'Only MySQL and SQLite are supported.');
        $this->addSql('CREATE TABLE category (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(180) NOT NULL, slug VARCHAR(180) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_64C19C1989D9B62 ON category (slug)');
        $this->addSql('CREATE TABLE project (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(180) NOT NULL, slug VARCHAR(180) NOT NULL, summary VARCHAR(500) NOT NULL, description CLOB NOT NULL, context CLOB NOT NULL, objectives CLOB NOT NULL, features CLOB NOT NULL, architecture CLOB NOT NULL, challenges CLOB NOT NULL, solutions CLOB NOT NULL, skills CLOB NOT NULL, featured_image VARCHAR(255) DEFAULT NULL, github_url VARCHAR(500) DEFAULT NULL, demo_url VARCHAR(500) DEFAULT NULL, is_published BOOLEAN NOT NULL, is_featured BOOLEAN NOT NULL, display_order INTEGER NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, category_id INTEGER NOT NULL, CONSTRAINT FK_2FB3D0EE12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2FB3D0EE989D9B62 ON project (slug)');
        $this->addSql('CREATE INDEX IDX_2FB3D0EE12469DE2 ON project (category_id)');
        $this->addSql('CREATE TABLE project_technology (project_id INTEGER NOT NULL, technology_id INTEGER NOT NULL, PRIMARY KEY (project_id, technology_id), CONSTRAINT FK_ECC5297F166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_ECC5297F4235D463 FOREIGN KEY (technology_id) REFERENCES technology (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_ECC5297F166D1F9C ON project_technology (project_id)');
        $this->addSql('CREATE INDEX IDX_ECC5297F4235D463 ON project_technology (technology_id)');
        $this->addSql('CREATE TABLE project_image (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, image_path VARCHAR(255) NOT NULL, alt_text VARCHAR(255) NOT NULL, display_order INTEGER NOT NULL, project_id INTEGER NOT NULL, CONSTRAINT FK_D6680DC1166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_D6680DC1166D1F9C ON project_image (project_id)');
        $this->addSql('CREATE TABLE technology (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(180) NOT NULL, slug VARCHAR(180) NOT NULL, category VARCHAR(180) NOT NULL, icon VARCHAR(30) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_F463524D989D9B62 ON technology (slug)');
        $this->addSql('CREATE TABLE user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649E7927C74 ON user (email)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE project_technology');
        $this->addSql('DROP TABLE project_image');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE technology');
        $this->addSql('DROP TABLE user');

    }
}
