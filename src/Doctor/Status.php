<?php

namespace VentureDrake\SiteKit\Doctor;

enum Status: string
{
    case Pass = 'pass';
    case Warn = 'warn';
    case Fail = 'fail';
    case Skip = 'skip';
}
