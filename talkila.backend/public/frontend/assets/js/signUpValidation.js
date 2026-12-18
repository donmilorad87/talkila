let nameStatus = {}
let emailStatus = {}
let passwordStatus = {}

function initSignUpValidation() {

    if (document.getElementById("signup-form")) {
        const nameInput = document.getElementsByClassName("name-input")[0]
        const emailInput = document.getElementsByClassName("email-input")[0]
        const passwordInput = document.getElementsByClassName("password-input")[0]
        const submitButton = document.getElementById("submit-button")
        const token = document.getElementById('signup-form').elements['_token']

        const nameWarn = document.getElementsByClassName("name-warn")[0]
        const emailWarn = document.getElementsByClassName("email-warn")[0]
        const passwordWarn = document.getElementsByClassName("password-warn")[0]

        const nameSvg = document.getElementsByClassName("verified-name-svg")[0]
        const emailSvg = document.getElementsByClassName("verified-email-svg")[0]
        const passwordSvg = document.getElementsByClassName("verified-password-svg")[0]

        const passwordValidationFields = document.getElementsByClassName('validationFields')[0]

        nameInput.addEventListener("input", nameHandler)
        emailInput.addEventListener("input", emailHandler)
        passwordInput.addEventListener("input", passwordHandler)
        // With reCAPTCHA, Google binds the button itself and calls onSignupCaptcha -> window.handleSubmitto once it has a token.
        // A click listener here as well would submit a second time, without a token.
        if(!document.getElementById('reCapatchaInputero')){
            submitButton.addEventListener("click", handleSubmit)
        }


        function nameHandler() {
            const check = nameCheck(nameInput.value)
            countLabelDriver({ el: nameInput, min: 4, max: 50 })
            nameStatus = check
            if (check.isOk) {
                nameInput.parentElement.getElementsByClassName('input-label')[0].style.color = '#1d293f'
                nameInput.classList.remove("error")
                nameInput.classList.add("ok")
                nameSvg.classList.add("active")
                nameWarn.classList.remove("active")
                nameInput.parentElement.getElementsByClassName('clear-button')[0].style.right = '42px'
            } else {
                nameInput.parentElement.getElementsByClassName('clear-button')[0].style.right='16px'
                nameInput.parentElement.getElementsByClassName('input-label')[0].style.color = '#FD2A18'
                nameInput.classList.add("error")
                nameInput.classList.remove("ok")
                nameSvg.classList.remove("active")
                nameWarn.classList.add("active")

                nameWarn.innerHTML = "&nbsp"
                nameWarn.innerHTML += check.hasName ? "" : translate.missingName + ","
                nameWarn.innerHTML += check.hasSurname ? "" : " " + translate.missingSurname + ","
                nameWarn.innerHTML += check.hasNumber ? " " + translate.noNumbers + "," : ""
                nameWarn.innerHTML += check.hasSymbol ? " " + translate.noSpecialCharacters + "," : ""
                nameWarn.innerHTML += check.lengthLimit ? " " + getPoTranslate('MINIMUM_AND_MAXIMUM_CHARACTERS', {'minimum_characters':'4', 'maximum_characters':'50'}) + "," : ""

                nameWarn.textContent = removeCommaFromValidationWarning(nameWarn.textContent)

            }
        }

        function emailHandler() {
            const check = emailCheck(emailInput.value)
            emailStatus = check
            if (check.isOk) {
                emailInput.parentElement.getElementsByClassName('input-label')[0].style.color = '#1d293f'
                emailInput.classList.remove("error")
                emailInput.classList.add("ok")
                emailSvg.classList.add("active")
                emailWarn.classList.remove("active")

                emailInput.parentElement.getElementsByClassName('clear-button')[0].style.right = '42px'
            } else {
                emailInput.parentElement.getElementsByClassName('clear-button')[0].style.right='16px'
                emailInput.parentElement.getElementsByClassName('input-label')[0].style.color = '#FD2A18'
                emailInput.classList.add("error")
                emailInput.classList.remove("ok")
                emailSvg.classList.remove("active")
                emailWarn.classList.add("active")
            }
        }

        function passwordHandler() {
            const check = passwordCheck(passwordInput.value)
            countLabelDriver({ el: passwordInput, min: 8, max: 50 })
            passwordStatus = check
            if (check.isOk) {

                passwordInput.parentElement.getElementsByClassName('input-label')[0].style.color = '#1d293f'
                passwordInput.classList.remove("error")
                passwordInput.classList.add("ok")
                passwordSvg.classList.add("active")
                passwordWarn.classList.remove("active")
                passwordValidationFields.style.maxHeight = '0px'
                passwordInput.parentElement.getElementsByClassName('clear-button')[0].style.right = '42px'

            } else {

                passwordValidationFields.innerHTML = ''
                passwordValidationFields.style.maxHeight = '100px'
                passwordInput.parentElement.getElementsByClassName('input-label')[0].style.color = '#FD2A18'
                passwordInput.classList.add("error")
                passwordInput.classList.remove("ok")
                passwordSvg.classList.remove("active")
                passwordWarn.classList.add("active")

                for (let i = 0; i < Object.keys(check).length; i++) {
                    if(Object.keys(check)[i] === 'isOk'){

                    }else{
                        if(Object.values(check)[i].isOk){

                            createValidationElements(passwordInput.parentElement.getElementsByClassName('validationFields')[0], 'green', check, i)

                        }else{

                            createValidationElements(passwordInput.parentElement.getElementsByClassName('validationFields')[0], 'red', check, i)

                        }
                    }

                }

            }
        }

        window.handleSubmitto = function(e, captchaToken) {
            helperRecapatcha(e, captchaToken)


        }

        function handleSubmit(e) {
            helperRecapatcha(e)


        }

        function helperRecapatcha(e, captchaToken){
            if(e){
                e.preventDefault()
            }

            nameHandler()
            emailHandler()
            passwordHandler()

            const postData = {
                name: nameInput.value,
                email: emailInput.value,
                password: passwordInput.value,
                token: token.value
            }
            // GDPR consents (<x-gdpr::registration-consents />): terms + privacy and the minimum age are required.
            const consent = (name) => document.getElementById(name)?.checked === true
            if (document.getElementById('gdpr_terms')) {
                if (consent('gdpr_terms') && consent('gdpr_age')) {
                    if (nameStatus.isOk && emailStatus.isOk && passwordStatus.isOk) {


                        let affiliateRefereeHash
                        if(getCookie('affiliateRefereeHash') !== ''){
                            affiliateRefereeHash = getCookie('affiliateRefereeHash')
                        }else{
                            affiliateRefereeHash = false
                        }

                        ajax({
                            type: 'POST',
                            headers: {
                                "Accept": 'application/json',
                                "X-CSRF-TOKEN": postData.token,
                                "Time-Zone-Offset-UTC": getCookie('timezone')
                            },
                            url: '/user-register',
                            data: {
                                'name': postData.name,
                                'email': postData.email,
                                'password': postData.password,
                                'g-recaptcha-response': captchaToken || '',
                                'affiliateRefereeHash': affiliateRefereeHash,
                                'gdpr_terms': 1,
                                'gdpr_age': 1,
                                'gdpr_marketing': consent('gdpr_marketing') ? 1 : 0
                            },
                            beforeSend: function () {
                                showLoading()
                            },
                            complete: function () {
                                hideLoading()
                            },
                            success: function (response) {
                                if (response.success) {
                                    deleteCookie('affiliateRefereeHash', '/account/signup')
                                    deleteCookie('affiliateRefereeHash', '/lp')
                                    showLoading()
                                    //toastify(response.message)

                                    //toastify(getPoTranslate('REDIRECTED_TO_LOGIN'))
                                    //setTimeout(function(){
                                        location.assign(response.path)
                                    //},5000)
                                } else {
                                    toastify(response.message)
                                }
                            },
                            error: function (error) {
                                Sentry.captureException(new SigunUpSubmitError(error))
                            }
                        })


                    } else {

                        console.log("signup failed", postData)
                        console.log("signup errors", { nameStatus, emailStatus, passwordStatus })

                    }
                } else {
                    toastify(getPoTranslate('YOU_MUST_AGREE_TERMS'))
                    document.getElementsByClassName('check-filed-wrap')[0].style.cssText = "border:1px solid #ea4335; border-radius:4px;"
                    setTimeout(function () {
                        document.getElementsByClassName('check-filed-wrap')[0].style.border = "1px solid white"
                    }, 4000)
                }
            }
        }
    }
}

class SigunUpSubmitError extends Error {
    constructor(message) {
        super(message)
        this.name = "LoginSubmitError"
    }
}

(function () {
    initSignUpValidation()
})();
