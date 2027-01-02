============================================
Rule ``blank_line_between_statement_groups``
============================================

Groups of statements of different kinds, and invocations on different targets,
must be separated by a blank line.

Description
-----------

Every list of statements is inspected: the file scope and every curly brace
block, such as a function body or the body of a control structure. A statement
is an initialization (``$foo = ...;``, where ``$foo`` does not appear earlier in
the same function, method, closure, property hook or file scope), a reassignment
(``$foo = ...;``, where ``$foo`` appears earlier), an assignment (to a property,
an array element or a static property, a compound assignment, an increment or
decrement, or ``unset()``), or an invocation (a call). A reassignment is never
separated from an initialization, an assignment or another reassignment next to
it, so an initialization and an assignment with only reassignments between them
are in the same group. Invocations on different targets form different groups:
the target is the variable a call chain starts from, or the class of a static
call, where ``$this``, ``self``, ``static`` and ``parent`` are the same target.
Any other statement ends a group and gets no blank line from this rule.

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
