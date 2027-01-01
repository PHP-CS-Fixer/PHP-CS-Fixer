===============================
Rule ``lambda_not_used_import``
===============================

Lambda must not import variables it doesn't use.

Warning
-------

This rule is RISKY
~~~~~~~~~~~~~~~~~~

Risky because removing the last captured variable from a static closure can
cause PHP 8.6 and later to reuse the same closure object. This can break code
that relies on distinct closure instances, for example when comparing closures
with ``===`` or using them as keys in ``WeakMap`` or ``SplObjectStorage``.

Examples
--------

Example #1
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -$foo = function() use ($bar) {};
   +$foo = function() {};

Rule sets
---------

The rule is part of the following rule sets:

- `@PhpCsFixer:risky <./../../ruleSets/PhpCsFixerRisky.rst>`_
- `@Symfony:risky <./../../ruleSets/SymfonyRisky.rst>`_

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\FunctionNotation\\LambdaNotUsedImportFixer <./../../../src/Fixer/FunctionNotation/LambdaNotUsedImportFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\FunctionNotation\\LambdaNotUsedImportFixerTest <./../../../tests/Fixer/FunctionNotation/LambdaNotUsedImportFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
