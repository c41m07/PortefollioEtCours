<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Create an administrator with a hidden password prompt.')]
final class CreateAdminCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (!$input->isInteractive()) {
            $io->error('Interactive input is required.');

            return Command::FAILURE;
        }
        $email = $io->ask('Administrator email', null, static function ($value) {
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Invalid email.');
            }

            return $value;
        });
        if ($this->em->getRepository(User::class)->findOneBy(['email' => $email])) {
            $io->error('Administrator already exists.');

            return Command::FAILURE;
        }
        $password = $io->askHidden('Password (at least 14 characters)', static function ($value) {
            if (mb_strlen($value ?? '') < 14) {
                throw new \RuntimeException('At least 14 characters required.');
            }

            return $value;
        });
        $user = (new User())->setEmail($email);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->flush();
        $io->success('Administrator created.');

        return Command::SUCCESS;
    }
}
