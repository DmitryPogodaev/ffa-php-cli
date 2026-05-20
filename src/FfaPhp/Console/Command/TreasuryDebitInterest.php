<?php
namespace FfaPhp\Console\Command;

use FfaPhp\Common\DebitInterestsFactory;
use FfaPhp\Common\Emailer;
use MfBfDriver\Bankflow\DebitInterests as BankflowDebitInterests;
use MfBfDriver\Common\BankflowClient;
use MfBfDriver\Common\MarketflowClient;
use MfBfDriver\Marketflow\DebitInterests as MarketflowDebitInterests;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

// http://symfony.com/doc/current/console.html
class TreasuryDebitInterest extends Command
{
    const EMAILED_MONTHS_FILE = '/tmp/databases-api-getDebitInterest-sent.txt';

    protected function configure()
    {
        $this
            ->setName('treasury:debit-interest')
            ->setDescription('Generate debit interests report for treasury.')
            ->setHelp('This command generates the treasury debit interests report.')
            ->addOption(
                'format',
                null,
                InputOption::VALUE_REQUIRED,
                'Format: html, json, emailIfAny',
                'html'
            )
            ->addOption(
                'date_month',
                null,
                InputOption::VALUE_REQUIRED,
                'Month to report in YYYY-MM format.',
                date('Y-m')
            )
            ->addOption(
                'accountType',
                null,
                InputOption::VALUE_REQUIRED,
                'Account type to include in the debit-interest report.',
                'Tanya'
            )
            ->addOption(
                'base',
                null,
                InputOption::VALUE_REQUIRED,
                'Marketflow/Bankflow base.',
                'Lebanon'
            )
            ->addOption(
                'location',
                null,
                InputOption::VALUE_REQUIRED,
                'Marketflow/Bankflow location.',
                'Beirut'
            )
            ->addOption(
                'notifyTracker',
                null,
                InputOption::VALUE_NONE,
                'Notify the contact tracker after running.'
            )
            ->addOption(
                'publishToBlog',
                null,
                InputOption::VALUE_NONE,
                'Publish the report before sending emailIfAny output.'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $format = $input->getOption('format');
        if (!in_array($format, array('html', 'json', 'emailIfAny'))) {
            throw new \InvalidArgumentException('Unsupported format. Please use html, json, or emailIfAny');
        }

        $accountType = $input->getOption('accountType');
        $dateMonth = $input->getOption('date_month');
        $base = $input->getOption('base');
        $location = $input->getOption('location');

        if ($format === 'emailIfAny' && !is_writable(dirname(self::EMAILED_MONTHS_FILE))) {
            throw new \RuntimeException(
                "Failed to save to cache '" . self::EMAILED_MONTHS_FILE . "' which months have been emailed about"
            );
        }

        if ($format === 'emailIfAny' && file_exists(self::EMAILED_MONTHS_FILE)) {
            $emailedMonths = explode("\n", file_get_contents(self::EMAILED_MONTHS_FILE));
            if (in_array($dateMonth . ',' . $accountType . ',' . $base, $emailedMonths)) {
                $this->notifyTrackerIfRequested($input);
                return 0;
            }
        }

        $marketflowClient = new MarketflowClient($base, $location, false);
        $bankflowClient = new BankflowClient($base, $location, 'FFA Private Bank');
        $marketflowWriter = new MarketflowDebitInterests($marketflowClient);
        $bankflowWriter = new BankflowDebitInterests($bankflowClient);

        $factory = new DebitInterestsFactory($accountType, $dateMonth, $marketflowWriter, $bankflowWriter);
        $debitInterests = $factory->shortcut();

        switch ($format) {
            case 'html':
                $output->write($debitInterests->toHtml());
                break;

            case 'json':
                $output->write(json_encode($debitInterests->interest));
                break;

            case 'emailIfAny':
                if (count($debitInterests->interest) === 0) {
                    $output->writeln("No data for {$dateMonth}");
                    return 0;
                }

                if ($input->getOption('publishToBlog')) {
                    $debitInterests->publish();
                }

                $emailer = new Emailer(
                    $debitInterests,
                    array('s.akiki@ffaprivatebank.com', 'shadi@akikieng.com')
                );
                $emailer->send();

                file_put_contents(
                    self::EMAILED_MONTHS_FILE,
                    $dateMonth . ',' . $accountType . ',' . $base . "\n",
                    FILE_APPEND
                );

                $output->writeln("Email sent for {$dateMonth}, {$accountType}, {$base}");
                break;
        }

        $this->notifyTrackerIfRequested($input);

        return 0;
    }

    private function notifyTrackerIfRequested(InputInterface $input)
    {
        if (!$input->getOption('notifyTracker')) {
            return;
        }

        $contactTrackerPath = dirname(__DIR__, 3) . '/contactTracker.php';
        if (file_exists($contactTrackerPath)) {
            require_once $contactTrackerPath;
            contactTracker('getDebitInterest.php');
        }
    }
}
