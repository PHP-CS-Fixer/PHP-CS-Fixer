==============================
Rule ``fully_multiline_array``
==============================

An array that spans multiple lines must have each element on its own line, with
the opening bracket at the end of its line and the closing bracket on a line of
its own.

Examples
--------

Example #1
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -$foo = [$bar,
   -    $baz, $qux];
   +$foo = [
   +    $bar,
   +    $baz,
   +    $qux
   +];
    $quux = [$bar, $baz, $qux];

Example #2
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -$foo = array('bar' => $bar,
   -    'baz' => $baz);
   +$foo = array(
   +    'bar' => $bar,
   +    'baz' => $baz
   +);

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\ArrayNotation\\FullyMultilineArrayFixer <./../../../src/Fixer/ArrayNotation/FullyMultilineArrayFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\ArrayNotation\\FullyMultilineArrayFixerTest <./../../../tests/Fixer/ArrayNotation/FullyMultilineArrayFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
