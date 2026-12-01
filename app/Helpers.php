<?php
/**
 * Handles flash notification throughout the application.
 *
 * @param  String $message           The primary message (i.e. Success!, Error!)
 * @param  String $secondary_message The secondary message (i.e. Customer created.)
 * @param  String $level             The CSS class name which determines the color of the message element.
 * @return null                      Flashes the data to the session.
 */
function flash($message, $secondary_message, $level = 'info')
{
    session()->flash('flash_message', $message);
    session()->flash('flash_secondary_message', $secondary_message);
    session()->flash('flash_message_level', $level);
}

/**
 * Formats activity log items for iteration.
 *
 * @param  String $description Activity type (created, updated, deleted, logged in, etc)
 * @param  String $subject     The model where the activity happened
 * @return String              A formatted string to call the appropriate view
 */
function formatActivityModelName($description, $subject)
{
    return str_replace(' ', '', $description) . '_' . strtolower(str_replace('App\\', '', $subject));
}

/**
 * URL of a file in public/ with a version taken from its contents, e.g. /css/tailwind.css?v=3f2a9c1b.
 * The version changes whenever the file changes, so browsers fetch the new copy after a deploy
 * without a hard refresh. (A file's modified time is not reliable for this on Laravel Cloud.)
 *
 * @param  string $path Path under public/, e.g. 'css/tailwind.css'
 * @return string
 */
function versioned_asset($path)
{
    static $versions = [];
    $path = ltrim($path, '/');

    if (! array_key_exists($path, $versions)) {
        $file = public_path($path);
        $versions[$path] = is_file($file) ? substr(md5_file($file), 0, 10) : null;
    }

    return asset($path) . ($versions[$path] ? '?v=' . $versions[$path] : '');
}
