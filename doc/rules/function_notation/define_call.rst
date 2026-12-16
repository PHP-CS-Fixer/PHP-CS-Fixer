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

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\FunctionNotation\\DefineCallFixer <./../../../src/Fixer/FunctionNotation/DefineCallFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\FunctionNotation\\DefineCallFixerTest <./../../../tests/Fixer/FunctionNotation/DefineCallFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
