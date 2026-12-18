
//review

function submitReview(){
    try {
        submitReviewXMLHttpRequestFunction()
    } catch (err) {
        Sentry.captureException(new Error('TryCatchSubmitReviewXMLHttpRequestFunction: ' + err));
    }
}

function submitReviewXMLHttpRequestFunction() {

    function submitReviewXMLHttpRequestFunctionHelper(mesage) {

        closePopup('reviewPopUp')

        setTimeout(function() {

            openPopup('completedPopUp')

            setTimeout(function() {
                toastify(mesage)
            }, 100)

            setTimeout(function() {
                showLoading()
            }, 4000)

            setTimeout(function() {
                location.assign(location.origin)
            }, 5000)
        }, 210)

    }

    const xhr = new XMLHttpRequest()
    const pointer = Number(window.reviewCarouselItemsCount) === 1 ? 0 : window.reviewCarouselItemIndex
    const token = document.querySelector('meta[name="csrf-token"]').content

    const data = {
        'user_id': call.call_type === CallTypes.GROUP ?
            Number(call.user_type) === UserTypes.PROVIDER ?
                document.getElementsByClassName('reviewSubmitButton')[pointer].dataset.userId :
                document.getElementsByClassName('reviewSubmitButton')[0].dataset.userId
            :
            document.getElementsByClassName('reviewSubmitButton')[0].dataset.userId,
        'booking_id': dataObj.active_users[0].booking_id /* 314 */ ,
        'stars_content': call.call_type === CallTypes.GROUP ?
            Number(call.user_type) === UserTypes.PROVIDER ?
                document.getElementsByClassName('rateAnswerUser')[pointer].dataset.rate
                :
                document.getElementsByClassName('rateAnswerUser')[0].dataset.rate
            :
            document.getElementsByClassName('rateAnswerUser')[0].dataset.rate,
        'stars_voice_quality': call.call_type === CallTypes.GROUP ?
            Number(call.user_type) === UserTypes.PROVIDER ?
                document.getElementsByClassName('rateAnswerVoiceVideo')[pointer].dataset.rate :
                document.getElementsByClassName('rateAnswerVoiceVideo')[0].dataset.rate
            :
            document.getElementsByClassName('rateAnswerVoiceVideo')[0].dataset.rate,
        'description': call.call_type === CallTypes.GROUP ?
            Number(call.user_type) === UserTypes.PROVIDER ?
                document.getElementsByClassName('innerCarouselElement')[pointer].getElementsByClassName('reviewDescription')[0].value :
                document.getElementsByClassName('innerCarouselElement')[0].getElementsByClassName('reviewDescription')[0].value
            :
            document.getElementsByClassName('innerCarouselElement')[0].getElementsByClassName('reviewDescription')[0].value,
        '_token' : token
        // 'state'                 : state || sta je ovo state?
    }

    xhr.onloadstart = function() {
        /* showLoading() */
    }

    xhr.onreadystatechange = function() {

        if (this.readyState === 4 && this.status === 200) {

            const response = JSON.parse(this.response)

            if (response.success === true) {

                if (call.call_type === CallTypes.ONE_TO_ONE) {
                    if (Number(call.user_type) === UserTypes.CLIENT) {

                        submitReviewXMLHttpRequestFunctionHelper(getPoTranslate('SUPPLIER_SUCCESSFULLY_REVIEWED'))
                    } else if (Number(call.user_type) === UserTypes.PROVIDER) {
                        submitReviewXMLHttpRequestFunctionHelper(getPoTranslate('CLIENT_SUCCESSFULLY_REVIEWED'))
                    }
                } else if (call.call_type === CallTypes.GROUP) {
                    if (Number(call.user_type) === UserTypes.CLIENT) {
                        submitReviewXMLHttpRequestFunctionHelper(getPoTranslate('SUPPLIER_SUCCESSFULLY_REVIEWED'))
                    } else if (Number(call.user_type) === UserTypes.PROVIDER) {

                        if (window.reviewCarouselItemsCount > 1) {
                            Carousel.get('#reviewCarousel')?.remove(window.reviewCarouselItemIndex)
                        } else {
                            submitReviewXMLHttpRequestFunctionHelper(getPoTranslate('SUPPLIER_SUCCESSFULLY_REVIEWED'))
                        }
                    }
                }
                toastify(response.message)
            } else if (response.success === false) {

                if (Object.keys(response.errors).length > 0) {
                    let errorString = ''

                    for (let i = 0; i < Object.keys(response.errors).length; i++) {
                        if (response.errors[Object.keys(response.errors)[i]].length > 0) {
                            response.errors[Object.keys(response.errors)[i]].forEach(error => errorString += error)
                        } else {
                            errorString += response.errors[Object.keys(response.errors)[i]]
                        }

                    }

                    toastify(errorString)

                } else if (response.message) {

                    toastify(response.message)

                } else {
                    toastify(getPoTranslate('SOMETHING_WENT_WRONG'))
                }

            }
            hideLoading()
        }
    }

    xhr.onloadend = function() {

        console.log('The request has completed.')
    }

    xhr.onerror = function(error) {
        Sentry.captureException(new Error('FeedbackSubmitError: ' + error + 'status: ' + this.statusText + '|| response: ' + this.statusText + ' || url: ' + location.href));
    }

    xhr.open("POST", "/frontend/api/feedback", true)

    xhr.setRequestHeader("Content-Type", "application/json;charset=UTF-8");
    xhr.setRequestHeader('Time-Zone-Offset-UTC', getCookie('timezone'));

    xhr.send(JSON.stringify(data))

}



function rateLogics() {
    if (document.getElementsByClassName('rate')[0]) {
        const rates = document.getElementsByClassName('rate')

        for (let i = 0; i < rates.length; i++) {

            const inputs = rates[i].getElementsByTagName('input')

            for (let j = 0; j < inputs.length; j++) {

                inputs[j].addEventListener('click', function() {

                    const parrentrateAnswer = this.parentElement.parentElement.parentElement.getElementsByClassName('rateAnswer')[0]

                    parrentrateAnswer.textContent = rateSwitchHelper(parseInt(this.value))
                    parrentrateAnswer.dataset.rate = this.value
                })

            }

        }
    }
}

function rateSwitchHelper(rate) {

    switch (rate) {
        case 1:
            return getPoTranslate('NOT_ENOUGH')
        case 2:
            return getPoTranslate('ENOUGH')
        case 3:
            return getPoTranslate('GOOD')
        case 4:
            return getPoTranslate('VERY_GOOD')
        case 5:
            return getPoTranslate('EXCELLENT')
    }
}

async function setReviewPopupups(){

    showLoading()

    const reviewPopup = document.getElementById('reviewPopUp')

    if (call.call_type === CallTypes.ONE_TO_ONE) {
        if (Number(call.user_type) === UserTypes.CLIENT) {
            const active_users = dataObj.active_users
            for (let i = 0; i < active_users.length; i++) {
                if (active_users[i].user_type === 2) {
                    setReviewPopupupsHelper(reviewPopup, active_users[i], 1, userObj1.id)
                }
            }
        } else if (Number(call.user_type) === UserTypes.PROVIDER) {
            const active_users = dataObj.active_users
            for (let i = 0; i < active_users.length; i++) {
                if (active_users[i].user_type === 1) {
                    setReviewPopupupsHelper(reviewPopup, active_users[i], 1, userObj1.id)
                }
            }
        }
    } else if (call.call_type === CallTypes.GROUP) {

        if (Number(call.user_type) === UserTypes.CLIENT) {
            const active_users = dataObj.active_users
            for (let i = 0; i < active_users.length; i++) {
                if (Number(active_users[i].user_type) === UserTypes.PROVIDER) {
                    console.log('aktivni user: ' + active_users[i], 'logged user object : ' + userObj1);
                    setReviewPopupupsHelper(reviewPopup, active_users[i], 1, userObj1.id)
                }
            }
        } else if (Number(call.user_type) === UserTypes.PROVIDER) {

            const active_users = dataObj.active_users
            const groupStudents = []

            for (let i = 0; i < active_users.length; i++) {
                if (active_users[i].user_type === UserTypes.CLIENT) {
                    groupStudents.push({
                        'user_id': active_users[i].user_id,
                        'name_of_user': active_users[i].name_of_user,
                        'user_image': active_users[i].user_image
                    })
                }
            }

            const clonedElement = document.getElementsByClassName('innerCarouselElement')[0]

            document.getElementById('reviewCarousel').innerHTML = ''
            document.getElementById('reviewCarousel').className = 'owl-carousel'

            for (let i = 0; i < groupStudents.length; i++) {
                const cln = clonedElement.cloneNode(true)

                setReviewPopupupsHelper(cln, groupStudents[i], i, userObj1.id)

                document.getElementById('reviewCarousel').appendChild(cln)

            }

            new Carousel("#reviewCarousel", {
                onChanged: callback,
                items: 1,
                dots: true,
                nav: true
            })

            function callback(event) {
                window.reviewCarouselItemsCount = event.item.count;
                window.reviewCarouselItemIndex = event.item.index;
            }

            document.getElementById('reviewCarousel').style.opacity = '1'


        }
    }

    rateLogics()

}
function setReviewPopupupsHelper(reviewPopup, active_user, ratePointer, user_id) {
    console.log(active_user);
    reviewPopup.getElementsByClassName('reviewName')[0].textContent = active_user.name_of_user
    reviewPopup.getElementsByClassName('review-inner')[0].getElementsByTagName('img')[0].src = active_user.user_image

    //rateUser

    const rateUser = reviewPopup.getElementsByClassName('rateUser')[0]
    const rateUserInputs = rateUser.getElementsByTagName('input')
    const rateUserLabels = rateUser.getElementsByTagName('label')
    console.log('ratePointer: ', ratePointer)
    for (let i = 0; i < rateUserInputs.length; i++) {
        rateUserInputs[i].id = rateUserInputs[i].id + ratePointer
        rateUserInputs[i].name = rateUserInputs[i].name + ratePointer
        rateUserLabels[i].htmlFor = rateUserLabels[i].htmlFor + ratePointer
    }

    //rateVoiceVideo

    const rateVoiceVideo = reviewPopup.getElementsByClassName('rateVoiceVideo')[0]
    const rateVoiceVideoInputs = rateVoiceVideo.getElementsByTagName('input')
    const rateVoiceVideoLabels = rateVoiceVideo.getElementsByTagName('label')

    for (let i = 0; i < rateVoiceVideoInputs.length; i++) {
        rateVoiceVideoInputs[i].id = rateVoiceVideoInputs[i].id + ratePointer
        rateVoiceVideoInputs[i].name = rateVoiceVideoInputs[i].name + ratePointer
        rateVoiceVideoLabels[i].htmlFor = rateVoiceVideoLabels[i].htmlFor + ratePointer
    }


    /* document.getElementsByClassName('reviewSubmitButton')[0].dataset.pointer = '1'
    document.getElementsByClassName('reviewSubmitButton')[0].dataset.pointerTalkType = '1' */

    reviewPopup.getElementsByClassName('reviewSubmitButton')[0].dataset.userId = user_id

    reviewPopup.getElementsByClassName('reviewSubmitButton')[0].addEventListener('click', submitReview)

}
