<?php

namespace VentureDrake\SiteKit\Doctor;

interface Check
{
    /**
     * Short name shown in the report.
     */
    public function name(): string;

    public function run(Site $site): Result;
}
