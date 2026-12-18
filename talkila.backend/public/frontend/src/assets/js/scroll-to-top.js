/* import {removeDots} from './dotNavigation.js' */

export function scrollToTop() {

    document.body.addEventListener('scroll', function() {

        const visible = document.body.scrollTop > 400

        document.getElementById('scroller').style.opacity = visible ? 1 : 0
        document.getElementById('scroller').style.pointerEvents = visible ? 'auto' : 'none'
    })

    document.getElementById('scroller').addEventListener('click',function(){


        document.getElementsByTagName('html')[0].style.scrollBehavior = 'smooth'
        setTimeout(function(){
            document.body.scrollTo(0, 0)
        })
        setTimeout(function(){
            document.getElementsByTagName('html')[0].style.scrollBehavior = 'unset'
        },310)
    })

}

