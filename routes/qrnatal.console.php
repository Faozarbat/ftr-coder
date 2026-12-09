<?php

// ---------------------------------------------------------------
// TEMPEL ISI FILE INI KE BAWAH routes/console.php
// Menghapus foto/video yang sudah lewat 7 hari, dicek tiap jam.
// ---------------------------------------------------------------

use Illuminate\Support\Facades\Schedule;

Schedule::command('qrnatal:purge')->hourly();
