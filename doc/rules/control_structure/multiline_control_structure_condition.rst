==============================================
Rule ``multiline_control_structure_condition``
==============================================

A control structure condition with multiple predicates must have each predicate
on its own line, with the opening parenthesis at the end of its line and the
closing parenthesis on a line of its own.

Warning
-------

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following options: ``control_structures``,
``minimum_predicates``.

Configuration
-------------

``control_structures``
~~~~~~~~~~~~~~~~~~~~~~

Control structures whose conditions to fix, where ``else if`` counts as
``elseif``.

Allowed values: a subset of ``['do_while', 'elseif', 'if', 'while']``

Default value: ``['do_while', 'elseif', 'if', 'while']``

``minimum_predicates``
~~~~~~~~~~~~~~~~~~~~~~

Minimum number of predicates a condition must hold to be fixed.

Allowed types: ``int``

Default value: ``2``

Examples
--------

Example #1
~~~~~~~~~~

*Default* configuration.

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -if ($a && $b) {
   +if (
   +    $a
   +    && $b
   +) {
        foo();
   -} elseif ($c || ($d && $e)) {
   +} elseif (
   +    $c
   +    || ($d && $e)
   +) {
        bar();
    }
    do {
        baz();
   -} while ($a
   -    and $b);
   +} while (
   +    $a
   +    and $b
   +);

Example #2
~~~~~~~~~~

With configuration: ``['control_structures' => ['if']]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
   -if ($a && $b) {
   +if (
   +    $a
   +    && $b
   +) {
        foo();
    }
    while ($a && $b) {
        bar();
    }

Example #3
~~~~~~~~~~

With configuration: ``['minimum_predicates' => 3]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    if ($a && $b) {
        foo();
    }
   -if ($a && $b && $c) {
   +if (
   +    $a
   +    && $b
   +    && $c
   +) {
        bar();
    }

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\ControlStructure\\MultilineControlStructureConditionFixer <./../../../src/Fixer/ControlStructure/MultilineControlStructureConditionFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\ControlStructure\\MultilineControlStructureConditionFixerTest <./../../../tests/Fixer/ControlStructure/MultilineControlStructureConditionFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
