<?php

namespace FfaPhp\Console\Command;

use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

// http://symfony.com/doc/current/console.html#testing-commands
class TreasuryDebitInterestTest extends \PHPUnit_Framework_TestCase
{
    public function setUp() {
        $application = new Application();
        $application->add(new TreasuryDebitInterest());

        $this->command = $application->find('treasury:debit-interest');
        $this->commandTester = new CommandTester($this->command);
    }

    public function testExecuteBare()
    {
        $this->commandTester->execute(array(
            'command'  => $this->command->getName()
        ));

        $this->assertContains('Html body of debit interests', $this->commandTester->getDisplay());
    }

    public function testExecuteFormatJson()
    {
        $this->commandTester->execute(array(
            'command' => $this->command->getName(),
            '--format' => 'json'
        ));

        $this->assertEquals('[]', $this->commandTester->getDisplay());
    }

    public function testExecuteFormatJsonDateMonth()
    {
        $this->commandTester->execute(array(
            'command' => $this->command->getName(),
            '--format' => 'json',
            '--date_month' => '2015-01'
        ));

        $this->assertEquals('[]', $this->commandTester->getDisplay());
    }

    public function testExecuteFormatEmailIfAny()
    {
        $this->commandTester->execute(array(
            'command' => $this->command->getName(),
            '--format' => 'emailIfAny',
            '--date_month' => '2015-01'
        ));

        $this->assertContains('No data for 2015-01', $this->commandTester->getDisplay());
    }

    public function testExecuteFormatEmailIfAnyAccountTypeTanyaNotifyPublish()
    {
        $this->commandTester->execute(array(
            'command' => $this->command->getName(),
            '--format' => 'emailIfAny',
            '--date_month' => '2015-01',
            '--accountType' => 'Tanya',
            '--notifyTracker' => true,
            '--publishToBlog' => true
        ));

        $this->assertContains('No data for 2015-01', $this->commandTester->getDisplay());
    }
}
