============================================
Rule ``blank_line_between_statement_groups``
============================================

Groups of statements of different kinds, and invocations on different targets,
must be separated by a blank line.

Description
-----------

A statement directly inside a function, method or closure body is an
initialization (``$foo = ...;``), an assignment (to a property, an array element
or a static property, a compound assignment, an increment or decrement, or
``unset()``), or an invocation (a call). Invocations on different targets form
different groups: the target is the variable a call chain starts from, or the
class of a static call, where ``$this``, ``self``, ``static`` and ``parent`` are
the same target. Any other statement ends a group and gets no blank line from
this rule.

Examples
--------

Example #1
~~~~~~~~~~

.. code-block:: diff

   --- Original
   +++ New
    <?php
    function foo() {
        $foo = new Foo();
        $bar = Bar::fromString('x');
   +
        $foo->baz = 5;
   +
        $foo->setBar($bar);
        $foo->qux();
   +
        self::assertSame(5, $foo->baz);
        self::assertTrue($foo->isQux());
   +
        $result = $foo->result();
   +
        self::assertSame('x', $result);
    }

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\Whitespace\\BlankLineBetweenStatementGroupsFixer <./../../../src/Fixer/Whitespace/BlankLineBetweenStatementGroupsFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\Whitespace\\BlankLineBetweenStatementGroupsFixerTest <./../../../tests/Fixer/Whitespace/BlankLineBetweenStatementGroupsFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
