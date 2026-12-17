================================
Rule ``phpdoc_type_indentation``
================================

A PHPDoc type that spans multiple lines must be indented by one level for each
line that opens a bracket which is not yet closed.

Description
-----------

Lines are neither joined nor split. Only types of annotations that support types
are changed.

Examples
--------

Example #1
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
     * @return array{
   - *  foo: array{
   - *  bar: int,
   - *  },
   - *  baz: string,
   + *     foo: array{
   + *         bar: int,
   + *     },
   + *     baz: string,
     * }
     */
    function foo() {}

Example #2
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
     * @phpstan-type Configuration array{
   - *         syntax?: 'long'|'short',
   - *     }
   + *     syntax?: 'long'|'short',
   + * }
     */
    final class Foo {}

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\Phpdoc\\PhpdocTypeIndentationFixer <./../../../src/Fixer/Phpdoc/PhpdocTypeIndentationFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\Phpdoc\\PhpdocTypeIndentationFixerTest <./../../../tests/Fixer/Phpdoc/PhpdocTypeIndentationFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
