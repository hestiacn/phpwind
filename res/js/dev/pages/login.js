/**
 * 登录页面 JavaScript
 * 纯 JS，无模板标签，所有数据通过 window.GV 传递
 */
(function() {
    'use strict';

    var GV = window.GV || {};

    function initLogin() {

        // 1. 聚焦提示
        var focus_tips = {
            username: GV.loginWay || '请输入用户名/邮箱',
            password: '',
            answer: '',
            myquestion: '',
            code: ''
        };

        // 2. DOM 元素
        var login_qa = $('#J_login_qa');
        var u_login_form = $('#J_u_login_form');
        var u_login_username = $('#J_u_login_username');
        var login_tip_username = $('#J_u_login_tip_username');

        // 3. 安全问题 HTML 模板
        var $qa_html = $(
            '<div class="form_group" id="J_qa_wrap">' +
            '   <label for="J_login_question">安全问题</label>' +
            '   <select id="J_login_question" name="question" class="select_4"></select>' +
            '</div>' +
            '<div class="form_group">' +
            '   <label for="J_login_answer">您的答案</label>' +
            '   <input id="J_login_answer" name="answer" type="text" class="input length_4" placeholder="请输入安全问题答案" />' +
            '   <span id="J_u_login_tip_answer" role="tooltip" aria-hidden="true"></span>' +
            '</div>'
        );

        var _statu = '';

        // 4. 验证码刷新
        $(document).on('click', '#J_verify_update_a', function(e) {
            e.preventDefault();
            var $img = $('#J_verify_code img');
            var src = $img.attr('src');
            if (!src) {
                src = GV.verifyUrl || '/index.php?controller=verify&action=show';
            }
            // 添加随机参数防止缓存
            var separator = src.indexOf('?') === -1 ? '?' : '&';
            $img.attr('src', src + separator + Math.random());
        });

        // 5. 自动加载验证码
        if ($('#J_verify_update_a').length) {
            setTimeout(function() {
                $('#J_verify_update_a').click();
            }, 100);
        }

        // 6. 表单验证
        u_login_form.validate({

            errorPlacement: function(error, element) {
                var target = $('#J_u_login_tip_' + element[0].name);
                if (target.length) {
                    target.html(error);
                }
            },

            errorElement: 'span',
            errorClass: 'tips_icon_error',
            validClass: 'tips_icon_success',
            onkeyup: false,
            focusInvalid: false,

            rules: {

                username: {
                    required: true,
                    remote: {
                        url: GV.checkNameUrl || '/index.php?controller=login&action=checkname',
                        dataType: 'json',
                        type: 'post',
                        data: {
                            username: function() {
                                return u_login_username.val();
                            }
                        },
                        complete: function(jqXHR, textStatus) {
                            if (textStatus !== 'success') return;
                            try {
                                var data = JSON.parse(jqXHR.responseText);
                                if (data.state === 'success') {
                                    if (data.message && data.message.safeCheck) {
                                        var q_arr = [];
                                        $.each(data.message.safeCheck, function(i, o) {
                                            q_arr.push('<option value="' + i + '">' + o + '</option>');
                                        });
                                        $qa_html.find('#J_login_question').html(q_arr.join(''));
                                        login_qa.html($qa_html).show();
                                        _statu = data.message._statu || '';
                                    } else {
                                        login_qa.html('');
                                    }
                                    login_tip_username.html('<span class="tips_icon_success">✓</span>');
                                } else {
                                    login_tip_username.html('<span class="tips_icon_error">' + (data.message || '用户名验证失败') + '</span>');
                                }
                            } catch (e) {
                                console.error('Remote username check error:', e);
                            }
                        }
                    }
                },

                password: {
                    required: true
                },

                question: {
                    required: function() {
                        return login_qa.is(':visible');
                    }
                },

                answer: {
                    required: function() {
                        return login_qa.is(':visible');
                    },
                    remote: {
                        url: GV.checkQuestionUrl || '/index.php?controller=login&action=checkquestion',
                        dataType: 'json',
                        type: 'post',
                        ignoreRepeat: true,
                        data: {
                            question: function() {
                                return $('#J_login_myquestion').length ?
                                    $('#J_login_myquestion').val() :
                                    $('#J_login_question').val();
                            },
                            answer: function() {
                                return $('#J_login_answer').val();
                            },
                            _statu: function() {
                                return _statu;
                            }
                        }
                    }
                },

                code: {
                    required: function() {
                        return $('#J_verify_code').is(':visible');
                    }
                }

            },

            highlight: false,

            unhighlight: function(element) {
                if (element.name === 'password') {
                    $('#J_u_login_tip_password').html('');
                }
                if (element.name === 'username') {
                    login_tip_username.html('');
                }
            },

            onfocusin: function(element) {
                var name = element.name;
                $(element).closest('.form_group').addClass('current');
                var tip = $('#J_u_login_tip_' + name);
                if (tip.length && focus_tips[name]) {
                    tip.html('<span class="reg_tips">' + focus_tips[name] + '</span>');
                }
            },

            onfocusout: function(element) {
                $(element).closest('.form_group').removeClass('current');
                if (element.name === 'username') {
                    this.element(element);
                }
            },

            messages: {
                username: {
                    required: '帐号不能为空'
                },
                password: {
                    required: '密码不能为空'
                },
                code: {
                    required: '验证码不能为空'
                },
                answer: {
                    required: '问题答案不能为空'
                }
            },

            submitHandler: function(form) {
                var $btn = $(form).find('button:submit');

                $(form).ajaxSubmit({

                    dataType: 'json',

                    beforeSubmit: function() {
                        if (window.Wind && Wind.Util) {
                            Wind.Util.ajaxBtnDisable($btn);
                        } else {
                            $btn.prop('disabled', true).text('登录中...');
                        }
                    },

                    success: function(data) {

                        if (data.state === 'success') {

                            // 需要设置安全问题
                            if (data.message && data.message.check && data.message.check.url) {
                                var checkUrl = data.message.check.url.replace(/&amp;/gm, '&');
                                $.post(checkUrl, function(html) {
                                    if (window.Wind && Wind.use) {
                                        Wind.use('dialog', function() {
                                            Wind.Util.ajaxBtnEnable($btn);
                                            Wind.dialog.html(html, {
                                                id: 'J_login_question_wrap',
                                                isDrag: true,
                                                isMask: false,
                                                onClose: function() {
                                                    u_login_username.focus();
                                                },
                                                callback: function() {
                                                    $('#J_login_question_wrap input:text:visible:first').focus();
                                                }
                                            });
                                        });
                                    } else {
                                        $btn.prop('disabled', false).text('登录');
                                        window.location.href = decodeURIComponent(data.referer || GV.homeUrl || '/');
                                    }
                                }, 'html');
                            } else {
                                window.location.href = decodeURIComponent(data.referer || GV.homeUrl || '/');
                            }

                        } else {

                            // 刷新验证码
                            $('#J_verify_update_a').click();

                            if (window.Wind && Wind.Util) {
                                Wind.Util.ajaxBtnEnable($btn);
                            } else {
                                $btn.prop('disabled', false).text('登录');
                            }

                            if (data.message && /答案/.test(data.message)) {
                                $('#J_u_login_tip_answer').html('<span class="tips_icon_error">' + data.message + '</span>');
                            } else {
                                if (window.Wind && Wind.Util) {
                                    Wind.Util.resultTip({
                                        elem: $btn,
                                        error: true,
                                        msg: data.message || '登录失败，请重试',
                                        follow: true
                                    });
                                } else {
                                    alert(data.message || '登录失败，请重试');
                                }
                            }
                        }
                    },

                    error: function() {
                        if (window.Wind && Wind.Util) {
                            Wind.Util.ajaxBtnEnable($btn);
                        } else {
                            $btn.prop('disabled', false).text('登录');
                        }
                        alert('网络请求失败，请检查网络连接');
                    }

                });
            }

        });

        // 7. 自定义问题切换
        u_login_form.on('change', '#J_login_question', function() {
            var $existing = $('#J_myquestion_wrap');
            if ($(this).val() === '-4') {
                if (!$existing.length) {
                    $('#J_qa_wrap').after(
                        '<div id="J_myquestion_wrap" class="form_group">' +
                        '   <label for="J_login_myquestion">自定义问题</label>' +
                        '   <input id="J_login_myquestion" type="text" name="myquestion" class="input length_4" placeholder="请输入自定义安全问题" />' +
                        '   <span id="J_u_login_tip_myquestion" role="tooltip"></span>' +
                        '</div>'
                    );
                }
            } else {
                $existing.remove();
            }
        });

        // 8. 自动聚焦
        var $firstInput = u_login_form.find('input.input:visible:first');
        if ($firstInput.length) {
            $firstInput.focus();
        }

        console.log('[Login] 页面初始化完成');
    }

    // 9. 页面加载执行
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLogin);
    } else {
        initLogin();
    }

})();