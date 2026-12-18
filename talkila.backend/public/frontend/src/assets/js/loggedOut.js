import { scrollDirection } from './detectScrollDirection.js';

import { inputRange } from './inputRange.js';

import { calculator } from './calculator.js';
import { Carousel } from './lib/Carousel.js'



function initCarousels() {

    if (window.innerWidth < 768) {
        mobileCarousels()
    } else if (window.innerWidth > 767) {
        desktopCarousels()
    }

    function removeActiveThumbs(x) {
        for (let i = 0; i < x.length; i++) {
            x[i].classList.remove('active');
        }
    }

    function owlClick(x, y) {
        for (let i = 0; i < x.length; i++) {
            x[i].addEventListener('click', function () {
                y.to(this.dataset.owlIndex)
            })
        }
    }

    function owlSwitch(x, y) {
        switch (x) {
            case 0:
                removeActiveThumbs(y)
                y[x].className += " active";
                break;
            case 1:
                removeActiveThumbs(y)
                y[x].className += " active";
                break;
            case 2:
                removeActiveThumbs(y)
                y[x].className += " active";
        }
    }

    function desktopCarousels() {

        setTimeout(function () {
            const owl2 = new Carousel("#slider-one", {
                margin: 20,
                dots: true,
                nav: false,
                stagePadding: 0,
                items: 1,
                autoplay: true,
                autoplayHoverPause: true
            });

            const carOne = document.getElementById('carousel-one').getElementsByClassName('slider-item')
            document.getElementById('slider-one').style.opacity = '1'
            owl2.on('changed', function (event) {
                owlSwitch(event.item.index, carOne)
            })

            owlClick(carOne, owl2)
        }, 30)

        setTimeout(function () {
            const owl3 = new Carousel("#slider-two", {
                margin: 20,
                dots: true,
                nav: false,
                items: 1,
                autoplay: true,
                autoplayHoverPause: true

            });

            const carTwo = document.getElementById('carousel-two').getElementsByClassName('slider-item')

            document.getElementById('slider-two').style.opacity = '1'
            owl3.on('changed', function (event) {

                owlSwitch(event.item.index, carTwo)

            })

            owlClick(carTwo, owl3)

        }, 60)

        setTimeout(function () {
            if (window.desktopCarouselsHelper !== 1) {
                desktopCarouselsHelper()
            }
            window.desktopCarousels = 1

        }, 65)
    }

    function desktopCarouselsHelper() {

        window.desktopCarouselsHelper = 1
    }

    function mobileCarousels() {

        setTimeout(function () {
            const owl4 = new Carousel("#mobile-slider-one", {
                margin: 20,
                dots: true,
                nav: false,
                stagePadding: 0,
                items: 1
            });
            document.getElementById('mobile-slider-one').style.opacity = '1'
        }, 30)
        setTimeout(function () {
            const owl5 = new Carousel("#mobile-slider-two", {
                margin: 20,
                dots: true,
                nav: false,
                stagePadding: 0,
                items: 1
            });
            document.getElementById('mobile-slider-two').style.opacity = '1'
        }, 60)
        window.mobileCarousels = 1

    }

    function initializeCarousels() {
        if (window.innerWidth < 768) {
            if (window.mobileCarousels !== 1) {

                mobileCarousels()
            }
        } else if (window.innerWidth > 767) {
            if (window.desktopCarousels !== 1) {
                desktopCarousels()
            }
        }
    }

    window.addEventListener("resize", initializeCarousels);




}

export function showMoreTalks() {

    const limit = 500

    const privateShowMore = document.getElementsByClassName('profile-talks__show-more')

    for (let i = 0; i < privateShowMore.length; i++) {
        privateShowMore[i].addEventListener('click', function () {

            displayTalks(this.dataset.userid, this.dataset.type, limit)
        })
    }

    const privateHideMore = document.getElementsByClassName('profile-talks__show-less')
    for (let i = 0; i < privateHideMore.length; i++) {
        privateHideMore[i].addEventListener('click', function () {


            const privateC = document.getElementsByClassName('privateC')

            for (let i = 0; i < privateC.length; i++) {

                const privateCourses = privateC[i].getElementsByClassName('privateCourseItem')

                for (let i = (privateCourses.length - 1); i >= 0; i--) {
                    if (i > 4) {

                        privateCourses[i].parentElement.removeChild(privateCourses[i])
                    }
                }


                const privateShowMore = document.getElementsByClassName('profile-talks__show-more')
                for (let i = 0; i < privateShowMore.length; i++) {
                    privateShowMore[i].parentElement.style.display = 'block'

                }

                const privateHideMore = document.getElementsByClassName('profile-talks__show-less')
                for (let i = 0; i < privateHideMore.length; i++) {
                    privateHideMore[i].parentElement.style.display = 'none'
                }

            }


        })
    }

    function displayTalks(user, type, limit) {
        const offset = document.getElementById('profile-teacher-talks').getElementsByClassName('privateCourseItem').length
        const xhr = new XMLHttpRequest()
        const url = '/teacher-talks?talk_type=' + type + '&limit=' + limit + '&teacherId=' + user + '&offset=' + offset  + '&teacher_username=' + location.pathname.split('/')[1]
        xhr.onloadstart = function () {
            showLoading()
        }
        xhr.onreadystatechange = function () {

            if (this.readyState == 4 && this.status == 200) {
                const response = JSON.parse(this.response)

                if (response.success === true) {

                    if (type === "1") {


                        const privateTeacherTalks = document.getElementById('profile-teacher-talks')
                        privateTeacherTalks.innerHTML += response.html

                        const mobilePrivateProfileTeacherTalks = document.getElementById('mobilePrivateProfileTeacherTalks')
                        mobilePrivateProfileTeacherTalks.innerHTML += response.htmlMobile

                        const privateShowMore = document.getElementsByClassName('profile-talks__show-more')
                        for (let i = 0; i < privateShowMore.length; i++) {
                            privateShowMore[i].parentElement.style.display = 'none'

                        }

                        const privateHideMore = document.getElementsByClassName('profile-talks__show-less')
                        for (let i = 0; i < privateHideMore.length; i++) {
                            privateHideMore[i].parentElement.style.display = 'block'
                        }




                    } /* else if (type === "2") {

                        let groupC = document.getElementsByClassName('groupC')
                        for (let i = 0; i < groupC.length; i++) {
                            groupC[i].innerHTML = response.html

                        }

                    } */
                } else {
                    toastify(getPoTranslate('COMUNICATION_WITH_API_SUCCES_FALSE'))
                }

            }
        }
        xhr.onloadend = function () {
            hideLoading()
        }
        xhr.onerror = function (error) {
            hideLoading()
            Sentry.captureException(new GetTeacherTalksError(error + 'status: ' + this.statusText + '|| response: ' + this.statusText + ' || url: ' + location.href));
        }

        xhr.open("GET", url, true)
        xhr.send()


    }
}


export function loggedOutHome() {
    initCarousels()
    scrollDirection()
    inputRange()
    calculator()

}
