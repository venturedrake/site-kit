<?php

namespace VentureDrake\SiteKit\Doctor;

use Throwable;
use VentureDrake\SiteKit\SiteProfile;

class Doctor
{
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

        return SiteProfile::asIndexable(function () use ($checks, $site): array {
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
     * @return array{passed: bool, results: list<array{check: string, status: string, messages: list<string>}>}
     */
    public static function report(array $results): array
    {
        return [
            'passed' => static::passed($results),
            'results' => array_map(fn (Result $result): array => $result->toArray(), $results),
        ];
    }
}
