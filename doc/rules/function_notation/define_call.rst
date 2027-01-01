====================
Rule ``define_call``
====================

Function ``define`` must not be called with the deprecated ``case_insensitive``
argument.

Warning
-------

This rule is RISKY
~~~~~~~~~~~~~~~~~~

Risky when the function ``define`` is overridden, or when running on PHP < 8.0,
where ``true`` makes the constant case-insensitive.

Examples
--------

Example #1
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -define('FOO', 'bar', false);
   +define('FOO', 'bar');

Example #2
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -define('FOO', 'bar', true);
   +define('FOO', 'bar');

Example #3
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -define('FOO', 'bar', case_insensitive: false);
   +define('FOO', 'bar');

Example #4
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -define(case_insensitive: false, constant_name: 'FOO', value: 'bar');
   +define(constant_name: 'FOO', value: 'bar');

Rule sets
---------

The rule is part of the following rule sets:

- `@PHP8x0Migration:risky <./../../ruleSets/PHP8x0MigrationRisky.rst>`_
- `@PHP8x1Migration:risky <./../../ruleSets/PHP8x1MigrationRisky.rst>`_
- `@PHP8x2Migration:risky <./../../ruleSets/PHP8x2MigrationRisky.rst>`_
- `@PHP8x3Migration:risky <./../../ruleSets/PHP8x3MigrationRisky.rst>`_
- `@PHP8x4Migration:risky <./../../ruleSets/PHP8x4MigrationRisky.rst>`_
- `@PHP8x5Migration:risky <./../../ruleSets/PHP8x5MigrationRisky.rst>`_
- `@PHP8x6Migration:risky <./../../ruleSets/PHP8x6MigrationRisky.rst>`_
- `@PHP80Migration:risky <./../../ruleSets/PHP80MigrationRisky.rst>`_ *(deprecated)*
- `@PHP82Migration:risky <./../../ruleSets/PHP82MigrationRisky.rst>`_ *(deprecated)*

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\FunctionNotation\\DefineCallFixer <./../../../src/Fixer/FunctionNotation/DefineCallFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\FunctionNotation\\DefineCallFixerTest <./../../../tests/Fixer/FunctionNotation/DefineCallFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
