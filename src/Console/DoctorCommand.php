<?php

namespace VentureDrake\SiteKit\Console;

use Illuminate\Console\Command;
use VentureDrake\SiteKit\Doctor\Doctor;
use VentureDrake\SiteKit\Doctor\Status;

class DoctorCommand extends Command
{
    protected $signature = 'site:doctor {--json : Print the results as JSON}';

    protected $description = 'Check the site\'s technical SEO: titles, canonicals, indexability, sitemap, robots, icons, structured data and tracking';

    public function handle(Doctor $doctor): int
    {
        $results = $doctor->run();
        $passed = Doctor::passed($results);

        if ($this->option('json')) {
            $this->line((string) json_encode(Doctor::report($results, $doctor->sources()), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $passed ? self::SUCCESS : self::FAILURE;
        }

        foreach ($results as $result) {
            $label = match ($result->status) {
                Status::Pass => '<info>PASS</info>',
                Status::Warn => '<comment>WARN</comment>',
                Status::Skip => '<comment>SKIP</comment>',
                Status::Fail => '<error>FAIL</error>',
            };

            $this->line("{$label}  {$result->check}");

            foreach ($result->messages as $message) {
                $this->line("      {$message}");
            }
        }

        if ($doctor->sources() !== []) {
            $this->newLine();
        }

        foreach ($doctor->sources() as $source) {
            $this->line("Source pages: checked {$source['checked']} of {$source['pages']} ({$source['source']})");

            if ($source['error'] !== null) {
                $this->line("      Failed: {$source['error']}");
            }
        }

        $this->newLine();
        $passed ? $this->info('Site check passed.') : $this->error('Site check failed.');

        return $passed ? self::SUCCESS : self::FAILURE;
    }
}
