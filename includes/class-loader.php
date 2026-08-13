<?php
/**
 * Plugin hook loader.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Loader {

    private array $actions = array();
    private array $filters = array();

    public function osiwoo_add_action( string $hook, object|string $component, string $callback, int $priority = 10, int $accepted_args = 1 ): void {
        $this->actions[] = array(
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args,
        );
    }

    public function osiwoo_add_filter( string $hook, object|string $component, string $callback, int $priority = 10, int $accepted_args = 1 ): void {
        $this->filters[] = array(
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args,
        );
    }

    public function osiwoo_run(): void {
        foreach ( $this->filters as $filter ) {
            add_filter(
                $filter['hook'],
                array( $filter['component'], $filter['callback'] ),
                $filter['priority'],
                $filter['accepted_args']
            );
        }

        foreach ( $this->actions as $action ) {
            add_action(
                $action['hook'],
                array( $action['component'], $action['callback'] ),
                $action['priority'],
                $action['accepted_args']
            );
        }
    }
}
