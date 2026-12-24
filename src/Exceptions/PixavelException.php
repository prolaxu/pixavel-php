<?php

namespace Pixavel\Exceptions;

use LogicException;

/** A page was written wrong. Always a developer error, never a user's. */
class PixavelException extends LogicException {}
