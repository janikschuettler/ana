<?php
/*
 * Copyright (c) 2017 Janik S
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

/*
 * These endpoints execute whatever SQL the client sends, with no
 * authentication and Access-Control-Allow-Origin: *. That is the original
 * 2017 design and it is documented in the README rather than rewritten — but
 * left open on a public server it lets anyone read, modify or drop the
 * database, so refuse anything that is not a read.
 *
 * Treat this as a seatbelt, not a wall. It inspects a string of SQL, and the
 * only control that really holds is granting the MySQL user SELECT and
 * nothing else. Do that as well.
 *
 * The one thing genuinely in its favour: mysqli::query() executes a single
 * statement, so "SELECT 1; DROP TABLE x" is rejected by MySQL as a syntax
 * error rather than run as two statements.
 *
 * Set this to true to serve the admin app, which needs INSERT/UPDATE/DELETE.
 * Only do that behind HTTP auth, an IP allow-list, or on localhost.
 */
$ALLOW_WRITES = false;

function assertReadOnlyStatement($sql)
{
  global $ALLOW_WRITES;

  if ($ALLOW_WRITES)
    return;

  // SELECT ... INTO OUTFILE writes to the server's filesystem, so passing the
  // leading-keyword test is not enough on its own.
  if (preg_match('/^\s*(SELECT|SHOW)\s/i', $sql)
      && !preg_match('/\sINTO\s+(OUT|DUMP)FILE\s/i', $sql))
    return;

  http_response_code(403);
  echo makeResponse(false, [
    "error" => "This endpoint accepts SELECT and SHOW statements only. Writes are disabled; see api/readonly.php.",
    "errorCode" => 0
  ]);
  exit();
}

?>
