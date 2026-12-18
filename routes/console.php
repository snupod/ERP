<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('erp:reminders')->dailyAt('07:30');
