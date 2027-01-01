=====================================
Rule ``php_unit_scenario_annotation``
=====================================

Replace legacy PHPUnit ``@scenario`` annotations with ``@test``.

Warning
-------

This rule is RISKY
~~~~~~~~~~~~~~~~~~

This fixer may change which methods PHPUnit runs as tests, including when a
class is wrongly seen as a PHPUnit test.

Examples
--------

Example #1
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
    final class MyTest extends \PHPUnit\Framework\TestCase
    {
        /**
   -     * @scenario
   +     * @test
         */
        public function itWorks(): void
        {
        }
    }

Rule sets
---------

The rule is part of the following rule sets:

- `@PHPUnit7x0Migration:risky <./../../ruleSets/PHPUnit7x0MigrationRisky.rst>`_
- `@PHPUnit7x2Migration:risky <./../../ruleSets/PHPUnit7x2MigrationRisky.rst>`_
- `@PHPUnit7x5Migration:risky <./../../ruleSets/PHPUnit7x5MigrationRisky.rst>`_
- `@PHPUnit8x4Migration:risky <./../../ruleSets/PHPUnit8x4MigrationRisky.rst>`_
- `@PHPUnit9x1Migration:risky <./../../ruleSets/PHPUnit9x1MigrationRisky.rst>`_
- `@PHPUnit10x0Migration:risky <./../../ruleSets/PHPUnit10x0MigrationRisky.rst>`_
- `@PHPUnit11x0Migration:risky <./../../ruleSets/PHPUnit11x0MigrationRisky.rst>`_
- `@PHPUnit12x0Migration:risky <./../../ruleSets/PHPUnit12x0MigrationRisky.rst>`_
- `@PHPUnit13x0Migration:risky <./../../ruleSets/PHPUnit13x0MigrationRisky.rst>`_
- `@PHPUnit75Migration:risky <./../../ruleSets/PHPUnit75MigrationRisky.rst>`_ *(deprecated)*
- `@PHPUnit84Migration:risky <./../../ruleSets/PHPUnit84MigrationRisky.rst>`_ *(deprecated)*
- `@PHPUnit91Migration:risky <./../../ruleSets/PHPUnit91MigrationRisky.rst>`_ *(deprecated)*
- `@PHPUnit100Migration:risky <./../../ruleSets/PHPUnit100MigrationRisky.rst>`_ *(deprecated)*

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\PhpUnit\\PhpUnitScenarioAnnotationFixer <./../../../src/Fixer/PhpUnit/PhpUnitScenarioAnnotationFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\PhpUnit\\PhpUnitScenarioAnnotationFixerTest <./../../../tests/Fixer/PhpUnit/PhpUnitScenarioAnnotationFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
