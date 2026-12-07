document.addEventListener("DOMContentLoaded", function () {

    const loginForm = document.getElementById("loginForm");

    if (!loginForm) {
        console.error("Login form not found.");
        return;
    }


    loginForm.addEventListener("submit", function (event) {

        event.preventDefault();


        const username =
            document.getElementById("username").value.trim();

        const password =
            document.getElementById("password").value;

        const userType =
            document.querySelector(
                'input[name="user_type"]:checked'
            ).value;


        if (!username || !password) {

            alert("Please enter username and password.");
            return;

        }


        /*
         * Send the form to login.php
         */

        const formData = new FormData();

        formData.append("username", username);
        formData.append("password", password);
        formData.append("user_type", userType);


        fetch("login.php", {

            method: "POST",

            body: formData

        })

        .then(function (response) {

            /*
             * If PHP redirects successfully,
             * fetch follows the redirect.
             */

            if (response.redirected) {

                window.location.href = response.url;
                return null;

            }

            return response.text();

        })

        .then(function (data) {

            if (data) {

                alert(data);

            }

        })

        .catch(function (error) {

            console.error(error);

            alert(
                "Unable to connect to the server. " +
                "Please make sure Apache and MySQL are running."
            );

        });

    });


    /* Show / hide password */

    const togglePassword =
        document.getElementById("togglePassword");

    const passwordInput =
        document.getElementById("password");


    if (togglePassword) {

        togglePassword.addEventListener("click", function () {

            if (passwordInput.type === "password") {

                passwordInput.type = "text";

            } else {

                passwordInput.type = "password";

            }

        });

    }

});