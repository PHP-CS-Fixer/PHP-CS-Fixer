===============================
Rule ``phpdoc_multiline_shape``
===============================

A PHPDoc array, list or object shape must have each item on its own line,
followed by a comma.

Description
-----------

Only shapes in multiline PHPDoc whose type fits on the line of its annotation
are changed.

Warning
-------

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following options:
``minimum_number_of_keys``, ``shapes``.

Configuration
-------------

``minimum_number_of_keys``
~~~~~~~~~~~~~~~~~~~~~~~~~~

Minimum number of keys a shape must have to be split.

Allowed types: ``int``

Default value: ``1``

``shapes``
~~~~~~~~~~

Shapes to split.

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
   - * @return array{foo: int, bar: array{baz: string}}
   + * @return array{
   + *     foo: int,
   + *     bar: array{
   + *         baz: string,
   + *     },
   + * }
     */
    function foo() {}

Example #2
~~~~~~~~~~

With configuration: ``['minimum_number_of_keys' => 2]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
     * @param array{foo: int} $foo
   - * @param object{bar: int, baz: string} $bar
   + * @param object{
   + *     bar: int,
   + *     baz: string,
   + * } $bar
     */
    function foo($foo, $bar) {}

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\Phpdoc\\PhpdocMultilineShapeFixer <./../../../src/Fixer/Phpdoc/PhpdocMultilineShapeFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\Phpdoc\\PhpdocMultilineShapeFixerTest <./../../../tests/Fixer/Phpdoc/PhpdocMultilineShapeFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
