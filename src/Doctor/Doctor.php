<?php

namespace VentureDrake\SiteKit\Doctor;

use Throwable;
use VentureDrake\SiteKit\SiteProfile;

class Doctor
{
    /**
     * Each page source's coverage from the last run.
     *
     * @var list<array{source: string, pages: int, checked: int, error: string|null}>
     */
    private array $sources = [];

    /**
     * Run every configured check against the site as production would serve it.
     *
     * @param  list<class-string<Check>>|null  $checks
     * @return list<Result>
     */
    public function run(?array $checks = null): array
    {
        $checks ??= (array) config('site-kit.doctor.checks', []);
        $site = new Site;

        $results = SiteProfile::asIndexable(function () use ($checks, $site): array {
            $results = [];

            foreach ($checks as $class) {
                $check = app($class);

                try {
                    $results[] = $check->run($site);
                } catch (Throwable $exception) {
                    $results[] = new Result($check->name(), Status::Fail, ['Check crashed: '.$exception->getMessage()]);
                }
            }

            return $results;
        });

        $this->sources = $site->sourceCoverage();

        return $results;
    }

    /**
     * How many pages each page source gave in the last run, how many were checked, and why a source failed.
     *
     * @return list<array{source: string, pages: int, checked: int, error: string|null}>
     */
    public function sources(): array
    {
        return $this->sources;
    }

    /**
     * @param  list<Result>  $results
     */
    public static function passed(array $results): bool
    {
        foreach ($results as $result) {
            if ($result->status === Status::Fail) {
                return false;
            }
        }

        return true;
    }

    /**
     * The results as the machine-readable report shared by `site:doctor --json` and the MCP tool.
     *
     * @param  list<Result>  $results
     * @param  list<array{source: string, pages: int, checked: int, error: string|null}>  $sources  From sources(); empty when no page sources are configured
     * @return array{passed: bool, results: list<array{check: string, status: string, messages: list<string>}>, sources: list<array{source: string, pages: int, checked: int, error: string|null}>}
     */
    public static function report(array $results, array $sources = []): array
    {
        return [
            'passed' => static::passed($results),
            'results' => array_map(fn (Result $result): array => $result->toArray(), $results),
            'sources' => $sources,
        ];
    }
}
