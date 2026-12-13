<?php

declare(strict_types=1);

namespace ChernegaSergiy\TerminalUi\Component;

use ChernegaSergiy\TerminalUi\Terminal\Key;

/**
 * Base class holding the state every component shares: its label and the
 * "interaction finished" flag.
 */
abstract class AbstractComponent implements Component
{
    protected string $label;
    protected bool $done = false;
    protected bool $allowEsc = false;
    protected bool $cancelled = false;

    /**
     * @param string $label Human-readable label (title, prompt) of the component.
     */
    protected function __construct(string $label)
    {
        $this->label = $label;
    }

    public function getLabel() : string
    {
        return $this->label;
    }

    public function isDone() : bool
    {
        return $this->done;
    }

    /**
     * Lets Esc cancel the component.
     */
    public function allowEsc() : static
    {
        $this->allowEsc = true;

        return $this;
    }

    /**
     * Whether the user has dismissed the component with Esc.
     */
    public function isCancelled() : bool
    {
        return $this->cancelled;
    }

    /**
     * The part of a default instruction that describes Esc, empty when Esc does not cancel.
     */
    protected function escHint() : string
    {
        return $this->allowEsc ? ', ESC to cancel' : '';
    }

    /**
     * Cancels the component if the key is Esc and cancelling is allowed. Cancellation is final.
     *
     * @return bool True if the component is cancelled and the key must not be processed further.
     */
    protected function handleCancel(Key|string $key) : bool
    {
        if (! $this->cancelled && $this->allowEsc && Key::Esc === $key) {
            $this->cancelled = true;
            $this->done = true;
        }

        return $this->cancelled;
    }

    /**
     * Components are valid unless they say otherwise.
     */
    public function isValid() : bool
    {
        return true;
    }
}
