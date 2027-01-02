=================================================
Rule ``phpdoc_trailing_comma_in_multiline_shape``
=================================================

A PHPDoc array, list or object shape that spans multiple lines must have a
trailing comma after its last item.

Description
-----------

Only shapes whose closing brace is at the start of a line are changed. No comma
is added after a last item that starts with ``...``.

Warning
-------

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following option: ``shapes``.

Configuration
-------------

``shapes``
~~~~~~~~~~

Shapes to add a trailing comma to.

Allowed values: a subset of ``['array', 'list', 'object']``

Default value: ``['array', 'list', 'object']``

Examples
--------

Example #1
~~~~~~~~~~

*Default* configuration.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
     * @return array{
     *     foo: int,
     *     bar: array{
   - *         baz: string
   - *     }
   + *         baz: string,
   + *     },
     * }
     */
    function foo() {}

Example #2
~~~~~~~~~~

With configuration: ``['shapes' => ['object']]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
     * @param array{
     *     foo: int
     * } $foo
     * @param object{
   - *     bar: int
   + *     bar: int,
     * } $bar
     */
    function foo($foo, $bar) {}

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\Phpdoc\\PhpdocTrailingCommaInMultilineShapeFixer <./../../../src/Fixer/Phpdoc/PhpdocTrailingCommaInMultilineShapeFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\Phpdoc\\PhpdocTrailingCommaInMultilineShapeFixerTest <./../../../tests/Fixer/Phpdoc/PhpdocTrailingCommaInMultilineShapeFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
