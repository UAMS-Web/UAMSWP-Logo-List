<?php

declare(strict_types=1);

/**
 * Supply only the parent classes TGMPA's bulk installer extends.
 *
 * The update branch of add_strings() defers to its parent, so that one string is
 * copied from WordPress' Bulk_Upgrader_Skin.
 */
class Plugin_Upgrader {}

class Bulk_Upgrader_Skin
{
    /** @var array<string, mixed> */
    public array $options = [];

    public object $upgrader;

    /**
     * @param  array<string, mixed>  $args
     */
    public function __construct(array $args = [])
    {
        $this->options = $args;
    }

    public function add_strings()
    {
        $this->upgrader->strings['skin_update_successful'] = '%s updated successfully.';
    }
}
