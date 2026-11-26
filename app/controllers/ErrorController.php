<?php

class ErrorController extends Controller
{
    public function notFoundAction(): void
    {
        $this->abort(404);
    }

    public function forbiddenAction(): void
    {
        $this->abort(403);
    }
}
