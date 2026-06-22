<?php

// Start (or resume) the PHP session so we can store/read data like
// the logged-in user's info and any error messages across page loads.
session_start();

// Pull in the database connection ($conn) defined in config.php so this
// script can run queries against the users table.
require_once '../logic/config.php';

/**
 * ------------------------------------------------------------------
 * SIGNUP WORKFLOW
 * ------------------------------------------------------------------
 * Triggered when the signup form on login_signup.php is submitted
 * (i.e. the form has a button named "signup").
 *
 * Step-by-step:
 * 1. Grab and store all submitted signup fields from $_POST.
 * 2. Hash the plain-text password before storing it (never store
 *    raw passwords).
 * 3. Check the database to see if the submitted email is already
 *    registered.
 * 4. If the email exists -> save an error message + which form was
 *    active into the session, then redirect back to the signup page
 *    so the error can be displayed there.
 * 5. If the email does NOT exist -> insert the new user record into
 *    the "users" table.
 * 6. Redirect back to the login/signup page either way (success or
 *    duplicate-email case), ending this request.
 * ------------------------------------------------------------------
 */
if (isset($_POST['signup'])) {
    // Read submitted signup form values.
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    // Securely hash the password using PHP's built-in default algorithm
    // (currently bcrypt) so the plain password is never stored.
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // Check if an account with this email already exists in the database.
    $checkEmail = $conn->query("SELECT email FROM users WHERE email = '$email'");
    if ($checkEmail->num_rows > 0) {
        // Email is taken -> store an error message in the session so the
        // login/signup page can display it after the redirect, and
        // remember that the signup form should stay open/active.
        $_SESSION['signup_error'] = "Email is already registered.";
        $_SESSION['active_form'] = 'signup';
        header("Location: ../pages/login_signup.php");
        exit();
    } else {
        // Email is free -> insert the new user record into the database
        // with the hashed password and selected role (user/admin/techn).
        $conn->query("INSERT INTO users (first_name, last_name, email, password, role) 
                      VALUES ('$first_name', '$last_name', '$email', '$password', '$role')");
    }

    // After a successful signup, redirect back to the login/signup page
    // (this will land on the default/login form since no error/active
    // form was set in this branch).
    header("Location: ../pages/login_signup.php");
    exit();
}

/**
 * ------------------------------------------------------------------
 * LOGIN WORKFLOW
 * ------------------------------------------------------------------
 * Triggered when the login form on login_signup.php is submitted
 * (i.e. the form has a button named "login").
 *
 * Step-by-step:
 * 1. Grab the submitted email and password from $_POST.
 * 2. Look up the user record matching that email in the database.
 * 3. If a matching record is found, verify the submitted password
 *    against the stored password hash.
 * 4. If the password matches -> store the user's basic info in the
 *    session (used elsewhere to identify who is logged in), then
 *    redirect to the correct dashboard based on their role
 *    (admin -> admin.php, techn -> techn.php, otherwise -> user.php).
 * 5. If no matching user OR the password is wrong -> fall through to
 *    the bottom of the function, store a generic "incorrect
 *    credentials" error in the session, remember the login form was
 *    active, and redirect back to login/signup page.
 * ------------------------------------------------------------------
 */
if (isset($_POST['login'])) {
    // Read submitted login credentials.
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Look up the user record by email.
    $result = $conn->query("SELECT * FROM users WHERE email = '$email'");
    if ($result->num_rows > 0) {
        // Email exists -> fetch the row as an associative array.
        $user = $result->fetch_assoc();
        // Verify the submitted plain-text password against the stored hash.
        if (password_verify($password, $user['password'])) {
            // Credentials are correct -> save basic user info into the
            // session so other pages know who is logged in.
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $user['email'];

            // Redirect to the correct dashboard depending on the user's role.
            if ($user['role'] === 'admin') {
                header("Location: ../pages/admin.php");
            } else if ($user['role'] === 'techn') {
                header("Location: ../pages/techn.php");
            } else {
                header("Location: ../pages/user.php");
            }
            exit();
        }
    }

    // Reached only if the email wasn't found OR the password didn't match.
    // Store a generic error (so we don't reveal whether the email exists)
    // and remember that the login form should remain active after redirect.
    $_SESSION['login_error'] = 'Incorrect credentials. Please input your correct email or password.';
    $_SESSION['active_form'] = 'login';
    header("Location: ../pages/login_signup.php");
    exit();
}
?>