============================================
Rule ``php_unit_data_provider_method_order``
============================================

Data provider methods must be grouped with the tests that use them.

Warning
-------

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following option: ``placement``.

Configuration
-------------

``placement``
~~~~~~~~~~~~~

When the tests use only one data provider, ``after`` keeps it in place if it
immediately follows the first test that uses it. Otherwise, the provider moves
after the last test that uses it. With ``before``, the provider goes before the
first test that uses it.

Allowed values: ``'after'`` and ``'before'``

Default value: ``'after'``

Examples
--------

Example #1
~~~~~~~~~~

*Default* configuration.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    class FooTest extends TestCase {
   -    public function dataProvider() {}
        /** @dataProvider dataProvider */
        public function testSomething($expected, $actual) {}
        /** @dataProvider dataProvider */
        public function testSomethingElse($expected, $actual) {}
   +    public function dataProvider() {}
    }

Example #2
~~~~~~~~~~

With configuration: ``['placement' => 'before']``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    class FooTest extends TestCase {
   +    public function dataProvider() {}
        /** @dataProvider dataProvider */
        public function testSomething($expected, $actual) {}
   -    public function dataProvider() {}
        /** @dataProvider dataProvider */
        public function testSomethingElse($expected, $actual) {}
    }

Rule sets
---------

The rule is part of the following rule set:

- `@PhpCsFixer <./../../ruleSets/PhpCsFixer.rst>`_

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\PhpUnit\\PhpUnitDataProviderMethodOrderFixer <./../../../src/Fixer/PhpUnit/PhpUnitDataProviderMethodOrderFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\PhpUnit\\PhpUnitDataProviderMethodOrderFixerTest <./../../../tests/Fixer/PhpUnit/PhpUnitDataProviderMethodOrderFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
