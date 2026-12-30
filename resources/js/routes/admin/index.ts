import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import users from './users'
import loginLogs from './login-logs'
import integrations from './integrations'
/**
* @see \App\Http\Controllers\Admin\AdminAboutController::about
 * @see app/Http/Controllers/Admin/AdminAboutController.php:16
 * @route '/admin/about'
 */
export const about = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: about.url(options),
    method: 'get',
})

about.definition = {
    methods: ["get","head"],
    url: '/admin/about',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\AdminAboutController::about
 * @see app/Http/Controllers/Admin/AdminAboutController.php:16
 * @route '/admin/about'
 */
about.url = (options?: RouteQueryOptions) => {
    return about.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminAboutController::about
 * @see app/Http/Controllers/Admin/AdminAboutController.php:16
 * @route '/admin/about'
 */
about.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: about.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Admin\AdminAboutController::about
 * @see app/Http/Controllers/Admin/AdminAboutController.php:16
 * @route '/admin/about'
 */
about.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: about.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Admin\AdminAboutController::about
 * @see app/Http/Controllers/Admin/AdminAboutController.php:16
 * @route '/admin/about'
 */
    const aboutForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: about.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminAboutController::about
 * @see app/Http/Controllers/Admin/AdminAboutController.php:16
 * @route '/admin/about'
 */
        aboutForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: about.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Admin\AdminAboutController::about
 * @see app/Http/Controllers/Admin/AdminAboutController.php:16
 * @route '/admin/about'
 */
        aboutForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: about.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    about.form = aboutForm
const admin = {
    users: Object.assign(users, users),
loginLogs: Object.assign(loginLogs, loginLogs),
integrations: Object.assign(integrations, integrations),
about: Object.assign(about, about),
}

export default admin