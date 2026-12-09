<?php defined('BASEPATH') || exit('No direct script access allowed');

class Admin_Controller extends Base_Controller
{
    protected $pager;
    protected $limit;
    protected $user_data;
    protected $ArrPosts;
    protected $company;
    protected $group_id;

    public function __construct()
    {
        $this->autoload['helpers'][]   = 'form';
        $this->autoload['helpers'][]   = 'app';
        $this->autoload['libraries'][] = 'Template';
        $this->autoload['libraries'][] = 'users/auth';

        parent::__construct();

        $this->load->model('identitas_model');

        /*Check If user has logged in*/
        if (!$this->auth->is_login()) {
            if ($this->input->is_ajax_request()) {
                $this->output
                    ->set_status_header(401)
                    ->set_content_type('application/json', 'utf-8')
                    ->set_output(json_encode([
                        'status'          => 0,
                        'msg'             => 'Sesi login Anda telah berakhir. Silakan login kembali.',
                        'session_timeout' => true
                    ]))
                    ->_display();
                exit;
            }
            redirect('login');
        }

        $idt                = $this->identitas_model->find(1);
        $this->user_data    = $this->auth->userdata();
        $this->company      = (isset($this->session->company) && is_object($this->session->company)) ? $this->session->company->id_perusahaan : null;
        $this->group_id     = (isset($this->session->group) && is_object($this->session->group)) ? $this->session->group->id_group : null;
        $this->form_validation->set_error_delimiters('', '');
        $companies          = $this->db->get_where('companies')->result();

        $positions = $this->db->get_where('positions', ['assign_user' => $this->auth->user_id(), 'company_id' => $this->company])->result();
        $ArrPos = [];
        foreach ($positions as $pos) {
            $ArrPos[] = $pos->id;
        }

        $this->ArrPosts         = $ArrPos;
        // Pagination config
        $this->pager = array(
            'full_tag_open'     => '<ul class="pagination pull-right" style="margin: 0 0 0;">',
            'full_tag_close'    => '</ul>',
            'next_link'         => '&rarr;',
            'prev_link'         => '&larr;',
            'next_tag_open'     => '<li>',
            'next_tag_close'    => '</li>',
            'prev_tag_open'     => '<li>',
            'prev_tag_close'    => '</li>',
            'first_tag_open'    => '<li>',
            'first_tag_close'   => '</li>',
            'last_tag_open'     => '<li>',
            'last_tag_close'    => '</li>',
            'cur_tag_open'      => '<li class="active"><a href="#">',
            'cur_tag_close'     => '</a></li>',
            'num_tag_open'      => '<li>',
            'num_tag_close'     => '</li>',
        );

        // Basic setup
        $this->template->set('userData', $this->user_data);
        $this->template->set('idt', $idt);
        $this->template->set('companies', $companies);
        $this->template->set('company_name', (isset($this->session->company->nm_perusahaan) ? $this->session->company->nm_perusahaan : 'PT. SENTRAL TEHNOLOGI MANAGEMEN'));

        // $this->template->set_theme('admin');
        $this->template->set_theme('dashboard');
        $this->template->set_layout('index');

        // $this->branch 		= $this->session->app_session['company_id'];

        //Overwrite if the request is ajax
        if ($this->input->is_ajax_request()) {
            $this->template->set_layout('ajax');
        }

        $this->form_validation->set_error_delimiters('', '');

        // Enforce menu-level read permission from group_menus for menus registered in `menus` table
        $this->_enforce_menu_access();
    }

    /**
     * Enforce group_menus read permission when accessing a route registered in `menus`.
     */
    protected function _enforce_menu_access()
    {
        if ($this->auth->is_admin() || $this->auth->user_id() == '1' || (string) $this->group_id === '1') {
            return;
        }

        $uri_path = strtolower(trim((string) $this->uri->uri_string(), '/'));
        if ($uri_path === '') {
            return;
        }

        // Shared read-only endpoints invoked by dashboard/monitoring/records viewers
        $whitelist_prefixes = [
            'procedures/printout',
            'procedures/load_file_flow',
        ];
        foreach ($whitelist_prefixes as $prefix) {
            if ($uri_path === $prefix || strpos($uri_path, $prefix . '/') === 0) {
                return;
            }
        }

        // Map routed aliases to canonical menu links
        $seg1 = strtolower((string) $this->uri->segment(1));
        $candidate_paths = [$uri_path];
        if ($seg1 === 'docs' || $seg1 === 'manage_documents') {
            $candidate_paths[] = 'docs/create';
        }

        $menus = $this->db->select('id, link')
            ->from('menus')
            ->where('status', 1)
            ->where('link !=', '#')
            ->where('link !=', '')
            ->get()
            ->result();

        if (!$menus) {
            return;
        }

        $best_len = 0;
        $matched_menu_ids = [];
        foreach ($menus as $menu) {
            $menu_link = strtolower(trim((string) $menu->link, '/'));
            if ($menu_link === '') {
                continue;
            }

            foreach ($candidate_paths as $cand) {
                if ($cand === $menu_link || strpos($cand, $menu_link . '/') === 0) {
                    $len = strlen($menu_link);
                    if ($len > $best_len) {
                        $best_len = $len;
                        $matched_menu_ids = [(int) $menu->id];
                    } elseif ($len === $best_len) {
                        $matched_menu_ids[] = (int) $menu->id;
                    }
                }
            }
        }

        if (empty($matched_menu_ids)) {
            return;
        }

        $has_read = $this->db->from('group_menus')
            ->where('group_id', $this->group_id)
            ->where('company_id', $this->company)
            ->where_in('menu_id', $matched_menu_ids)
            ->where('read', '1')
            ->count_all_results() > 0;

        if (!$has_read) {
            $this->_deny_menu_access('Anda tidak memiliki hak akses untuk membuka menu ini.');
        }
    }

    /**
     * Check if current user/group has download permission for a menu link.
     *
     * @param string $menu_link
     * @return bool
     */
    protected function _check_download_permission($menu_link)
    {
        return can_download_menu($menu_link);
    }

    /**
     * Require a specific action ('read'|'create'|'update'|'delete'|'download') on a menu link.
     *
     * @param string $menu_link
     * @param string $action
     * @return bool
     */
    protected function _require_menu_action($menu_link, $action = 'read')
    {
        $perm = get_menu_permission($menu_link);
        if (!empty($perm[$action]) && (int) $perm[$action] === 1) {
            return true;
        }

        $this->_deny_menu_access('Anda tidak memiliki hak akses (' . $action . ') untuk melakukan aksi ini.');
        return false;
    }

    /**
     * Respond to unauthorized access cleanly for both AJAX/JSON and page requests.
     */
    protected function _deny_menu_access($message = 'Akses ditolak.')
    {
        if ($this->input->is_ajax_request()) {
            $this->output
                ->set_status_header(403)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode([
                    'status' => 0,
                    'msg'    => $message,
                ]))
                ->_display();
            exit;
        }

        $this->template->set_message($message, 'error');
        redirect('dashboard');
        exit;
    }
}
/* End of file Admin_Controller.php */
